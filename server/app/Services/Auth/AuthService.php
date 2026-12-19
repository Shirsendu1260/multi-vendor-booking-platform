<?php

namespace App\Services\Auth;

use App\Libraries\TokenHelper;
use App\Models\RefreshToken;
use App\Models\User;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService {
    /**
     * @return array{user: User, tokens: array}
     */
    public function register(array $data): array {
        // If the user already exists, throw an exception
        $userExists = User::existsByEmail($data['email']);
        if($userExists) {
            // withMessages() is a static factory method that returns an already-constructed ValidationException instance
            // We don't need to use 'new'.
            throw ValidationException::withMessages([
                'email' => [__('auth.user_email_already_exists')]
            ]);
        }

        // Create the user, role is set to 'customer' by default
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
        ]);

        // Create tokens
        $tokens = TokenHelper::createTokens(
            $user,
            $data['ip_address'] ?: '',
            $data['user_agent'] ?: ''
        );

        $result = [
            'user' => $user->refresh(), // Updates $user variable with latest data from DB
            'tokens' => $tokens,
        ];

        return $result;
    }

    public function login(array $credentials): array {
        // Attempt to authenticate the user
        $attemptAuth = Auth::setTTL((int) config('jwt.ttl'))->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ]);
        if(!$attemptAuth) {
            throw new AuthenticationException(__('auth.invalid_credentials'));
        }

        // Get the authenticated user and issue new pair of tokens (access + refresh)
        $user = Auth::user();
        $tokens = TokenHelper::createTokens(
            $user,
            $credentials['ip_address'] ?: '',
            $credentials['user_agent'] ?: ''
        );

        $result = [
            'user' => $user,
            'tokens' => $tokens,
        ];

        return $result;
    }

    public function refresh(array $data): array {
        // If the refresh token is not provided, throw an exception
        $plainRefreshToken = $data['refresh_token'] ?: null;
        if(!$plainRefreshToken) {
            throw new AuthenticationException(__('auth.refresh_token_required'));
        }

        // Validation 1:
        // If it is provided, validate it (the JWT) and get the user associated with it
        // Temporarily extend the allowed token lifespan to match the refresh window (so it isn't rejected as expired),
        // manually pass in the raw refresh token, and verify its signature and validity to fetch and return the matching
        // User from the database.
        // In simple words, this means "check if the refresh token is valid and not expired, and get the user associated with it."
        // setTTL() here only tells the JWT package which lifetime to use while checking;
        // the expiry already inside the token is still what decides whether it is valid.
        $user = Auth::setTTL((int) config('jwt.refresh_ttl'))->setToken($plainRefreshToken)->authenticate();
        if(!$user) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // A token signed with our secret is not automatically a refresh token.
        // Access tokens have the same signature, so check the explicit claim too.
        if(!TokenHelper::hasValidTokenClaims(TokenHelper::TOKEN_TYPE_REFRESH, $user)) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // Validation 2:
        // Validate the refresh token against the refresh_tokens table too, to ensure it is still valid and has not been
        // revoked or expired.
        $isRefreshTokenValid = TokenHelper::validateRefreshToken($user->id, $plainRefreshToken);
        if(!$isRefreshTokenValid) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // Rotate the refresh token: revoke the old database row before giving out
        // a new one. revokeRefreshToken() is a conditional update, so two simultaneous
        // refresh requests using the same token cannot both succeed.
        $isOldTokenRevoked = RefreshToken::revokeRefreshToken($user->id, $plainRefreshToken);
        if(!$isOldTokenRevoked) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // Also blacklist the old refresh JWT itself. The database row is already
        // revoked, but this gives us a second barrier if the token is reused.
        Auth::invalidate(true);

        // If the refresh token is absolutely valid, issue new pair of tokens (access + refresh)
        $tokens = TokenHelper::createTokens(
            $user,
            $data['ip_address'] ?: '',
            $data['user_agent'] ?: ''
        );

        $result = [
            'user' => $user,
            'tokens' => $tokens,
        ];

        return $result;
    }

    public function logout(array $data): void {
        // If the tokens are not provided, throw an exception
        $plainRefreshToken = $data['refresh_token'] ?: null;
        $plainAccessToken = $data['access_token'] ?: null;
        if(!$plainRefreshToken || !$plainAccessToken) {
            throw new AuthenticationException(__('auth.tokens_required'));
        }

        // Validation 1:
        // Validate the refresh token (the JWT) and get the user associated with it
        $user = Auth::setTTL((int) config('jwt.refresh_ttl'))->setToken($plainRefreshToken)->authenticate();
        if(!$user) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // Make sure the cookie really contains a refresh token and that it belongs
        // to the user's current token version.
        if(!TokenHelper::hasValidTokenClaims(TokenHelper::TOKEN_TYPE_REFRESH, $user)) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // Validation 2:
        // Validate the refresh token against the refresh_tokens table too, to ensure it is still valid
        $isRefreshTokenValid = TokenHelper::validateRefreshToken($user->id, $plainRefreshToken);
        if(!$isRefreshTokenValid) {
            throw new AuthenticationException(__('auth.invalid_refresh_token'));
        }

        // If the refresh token is valid, revoke it from the database
        $isRevoked = RefreshToken::revokeRefreshToken($user->id, $plainRefreshToken);
        if(!$isRevoked) {
            throw new ModelNotFoundException(__('auth.refresh_token_revoke_failed'));
        }

        // Now invalidate the refresh token (the JWT) itself and revoke it, if it is valid
        $refreshToken = Auth::getToken();
        if($refreshToken) {
            Auth::invalidate(true);
        } 
        else {
            throw new Exception(__('auth.refresh_token_revoke_failed'));
        }

        // Validation 3:
        // Validate the access token (the JWT) and get the user associated with it
        $user = Auth::setTTL((int) config('jwt.ttl'))->setToken($plainAccessToken)->authenticate();
        if(!$user) {
            throw new AuthenticationException(__('auth.invalid_access_token'));
        }

        // The route middleware already checked this access token, but logout uses
        // the raw Bearer token again here, so repeat the check before invalidating it.
        if(!TokenHelper::hasValidTokenClaims(TokenHelper::TOKEN_TYPE_ACCESS, $user)) {
            throw new AuthenticationException(__('auth.invalid_access_token'));
        }

        // Now invalidate the access token (the JWT) itself and revoke it, if it is valid
        $accessToken = Auth::getToken();
        if($accessToken) {
            Auth::invalidate(true);
        } else {
            throw new Exception(__('auth.access_token_revoke_failed'));
        }
    }

    public function activeSessions(User $user): array {
        return RefreshToken::getActiveSessions($user->id);
    }

    public function revokeSession(User $user, string $refreshTokenUUID): void {
        $isRefreshTokenRevoked = RefreshToken::revokeActiveSession($user->id, $refreshTokenUUID);

        if(!$isRefreshTokenRevoked) {
            throw new ModelNotFoundException(__('auth.session_revoke_failed'));
        }
    }

    public function revokeAllSessions(User $user): void {
        // Revoke every active refresh token row, then increase token_version.
        // Old JWTs still have the old version number, so they stop working right away.
        RefreshToken::revokeAllActiveSessions($user->id);
        $user->increment('token_version');
    }

    public function resetPassword(User $user, string $newPassword): void {
        // New password cannot be same as the user's old password
        if(Hash::check($newPassword, $user->password)) {
            throw ValidationException::withMessages([
                'new_password' => [__('profile.same_as_current')]
            ]);
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        // Revoke all existing refresh tokens for the user to force re-login with the new password
        // token_version is also increased, so old access tokens stop working too.
        $this->revokeAllSessions($user);
    }
}