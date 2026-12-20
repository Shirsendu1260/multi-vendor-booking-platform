<?php

namespace App\Http\Middleware;

use App\Libraries\TokenHelper;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccessToken
{
    // This runs after auth:api.
    // 1. Check token_type so a refresh token cannot be used as an access token.
    // 2. Check token_version so old tokens stop working after a password change/reset.
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \Tymon\JWTAuth\JWTGuard $guard */
        $guard = Auth::guard('api');

        // reads claims from the current request's JWT
        $payload = $guard->payload();

        // resolves the User model this token belongs to
        $user = $guard->user();

        // Protected routes only accept access tokens.
        // Stops someone sending a refresh token as if it were an access token (both are signed with the same secret, 
        // so without this claim check, a refresh token would otherwise pass as valid).
        if($payload->get(TokenHelper::CLAIM_TOKEN_TYPE) !== TokenHelper::TOKEN_TYPE_ACCESS) {
            throw new AuthenticationException(__('auth.invalid_access_token'));
        }

        if($user === null) {
            throw new AuthenticationException(__('auth.invalid_access_token'));
        }

        // Password change/reset increases users.token_version.
        // Old tokens still have the old number, so they fail this check.
        if((int) $payload->get(TokenHelper::CLAIM_TOKEN_VERSION) !== (int) $user->token_version) {
            throw new AuthenticationException(__('auth.invalid_access_token'));
        }

        return $next($request);
    }
}
