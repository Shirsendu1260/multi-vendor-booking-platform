<?php

namespace App\Libraries;

use App\Models\RefreshToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class TokenHelper {
    // Claim names used inside both JWTs. Keeping them as constants avoids typos.
    public const CLAIM_TOKEN_TYPE = 'token_type';
    public const CLAIM_TOKEN_VERSION = 'token_version';
    public const TOKEN_TYPE_ACCESS = 'access';
    public const TOKEN_TYPE_REFRESH = 'refresh';

    public static function createTokens(User $user, string $ipAddress, string $userAgent): array {
        // Create access token
        // Set the TTL (time to live) for the access token based on the configuration
        $accessTtl = (int) config('jwt.ttl');
        $refreshTtl = (int) config('jwt.refresh_ttl');

        // Both tokens use the same secret, so we add a token_type claim.
        // Without it, a refresh token could be used as an access token.
        // token_version lets us reject old tokens after a password change/reset.
        $accessClaims = [
            self::CLAIM_TOKEN_TYPE => self::TOKEN_TYPE_ACCESS,
            self::CLAIM_TOKEN_VERSION => (int) $user->token_version,
        ];
        $accessToken = Auth::setTTL($accessTtl)->claims($accessClaims)->login($user);

        // Create refresh JWT token which contains user's ID
        // Refresh tokens live longer and are only returned in an HttpOnly cookie.
        $refreshClaims = [
            self::CLAIM_TOKEN_TYPE => self::TOKEN_TYPE_REFRESH,
            self::CLAIM_TOKEN_VERSION => (int) $user->token_version,
        ];
        $refreshToken = Auth::setTTL($refreshTtl)->claims($refreshClaims)->login($user);
        $refreshTokenStr = (string) $refreshToken;

        // Clear the temporary claims and TTL so later tokens in this request do not reuse them.
        Auth::setTTL($accessTtl)->claims([]);

        // Store refresh token in database
        RefreshToken::create([
            'fk_user_id' => $user->id,
            'token_hash' => Hash::make($refreshTokenStr),
            'ip_address' => $ipAddress ?: null, // Returns $ipAddress if truthy, otherwise null
            'user_agent' => $userAgent ?: null,
            'expires_at' => now()->addMinutes($refreshTtl),
            'created_at' => Carbon::now()
        ]);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshTokenStr,

            // 'bearar' is a common type for access tokens in OAuth 2.0, indicating that the token is a bearer token,
            // which means that whoever possesses the token can use it to access the associated resources.
            'token_type' => 'bearer',

            // Auth::factory()->getTTL() means "get the time to live (TTL) for the token in minutes."
            // We multiply by 60 to convert it to seconds, which is a common format for APIs.
            // It is for the access token, not the refresh token.
            // The refresh token's expiration is managed separately in the database.
            // We use $accessTtl here because creating the refresh token above changes the factory TTL.
            'expires_in' => $accessTtl * 60, // in seconds
        ];
    }

    public static function validateRefreshToken(int $userId, string $plainRefreshToken): bool {
        // Get the refresh token record from the database for this user and the provided plain refresh token
        $refreshTokenRecord = RefreshToken::findRefreshTokenRecordByUserAndToken($userId, $plainRefreshToken);

        // If no record is found, return false, else true
        return $refreshTokenRecord !== null;
    }

    public static function refreshTokenCookie(string $refreshToken) {
        $isLocal = app()->environment('local');

        return cookie(
            'refresh_token', // Cookie name
            $refreshToken, // Value (raw refresh token)
            (int) config('jwt.refresh_ttl'), // Lifetime in minutes
            '/', // Path '/' means the cookie is valid for all routes
            null, // null = current host domain only (not shared with subdomains)

            // secure: true = cookie is only sent over HTTPS (required for SameSite=None)
            $isLocal ? false : true,

            // httpOnly: true = JavaScript cannot access the cookie, helping prevent XSS-based token theft
            true,

            false, // raw: false = Laravel URL-encodes the cookie value automatically

            // sameSite: none = allows the cookie to be sent in cross-site requests (required in production)
            // sameSite: lax = suitable for local development when frontend and backend use the same site
            // 'lax' = sends cookies with same-site requests and cross-site top-level navigations (e.g.,
            // clicking a link), but not cross-site fetch/AJAX requests
            $isLocal ? 'lax' : 'none'
        );
    }

    // Check the token_type and token_version claims added in token
    public static function hasValidTokenClaims(string $expectedType, User $user): bool {
        $payload = Auth::getPayload();
        $tokenType = $payload->get(TokenHelper::CLAIM_TOKEN_TYPE);
        $tokenVersion = (int) $payload->get(TokenHelper::CLAIM_TOKEN_VERSION);

        if($tokenType !== $expectedType) {
            return false;
        }

        if($tokenVersion !== (int) $user->token_version) {
            return false;
        }

        return true;
    }
}
