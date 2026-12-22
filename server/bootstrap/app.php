<?php

use App\Libraries\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tymon\JWTAuth\Exceptions\JWTException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // applies default 'api' rate limiter (custimized in AppServiceProvider.php) to all API routes
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Default given by Laravel, but we want to make sure that if the request is for an API route,
        // we return JSON instead of HTML.
        // If the request is for an API route (like 'v1/*'), we want to return JSON responses for exceptions.
        // This callback stops here if the request is not for an API route, allowing Laravel to handle it normally.
        // Which will not execute the below exception renderers, and will instead return the default HTML error pages.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('v1/*') || $request->expectsJson(),
        );

        // For validation errors
        $exceptions->render(function (ValidationException $e) {
            return ApiResponse::error($e->errors(), __('general.validation_failed'), 422);
        });

        // Model (resource) not found errors
        $exceptions->render(function (ModelNotFoundException $e) {
            return ApiResponse::error(null, __('general.not_found'), 404);
        });

        // Auth errors
        // Keep the service's specific message when it has one
        $exceptions->render(function (AuthenticationException $e) {
            $message = $e->getMessage();
            if($message === '' || $message === 'Unauthenticated.') {
                $message = __('general.unauthenticated');
            }
            return ApiResponse::error(null, $message, 401);
        });

        // JWT related errors
        $exceptions->render(function (JWTException $e) {
            return ApiResponse::error(null, __('auth.invalid_or_expired_token'), 401);
        });

        // Authorization errors
        $exceptions->render(function (AuthorizationException $e) {
            return ApiResponse::error(null, __('general.unauthorized'), 403);
        });

        // Other HTTP exceptions (for example 404, 405, 429, 410 and 403 from
        // Symfony/Laravel). These exceptions already know their real HTTP status,
        // so use getStatusCode() instead of getCode(). getCode() is usually 0 and
        // would incorrectly turn these normal client errors into 500 responses.
        $exceptions->render(function (HttpExceptionInterface $e) {
            $statusCode = $e->getStatusCode();
            $message = $e->getMessage();

            if($message === '') {
                if($statusCode === 401) {
                    $message = __('general.unauthenticated');
                } 
                elseif($statusCode === 403) {
                    $message = __('general.unauthorized');
                } 
                elseif($statusCode === 404) {
                    $message = __('general.not_found');
                } 
                else {
                    $message = __('general.something_went_wrong');
                }
            }

            return ApiResponse::error(null, $message, $statusCode);
        });

        // Catch all other exceptions
        // Last option for anything unexpected. Returning the real exception
        // message in local development can expose database errors and file paths,
        // so keep the response generic and let Laravel log the real error.
        $exceptions->render(function (Throwable $e) {
            $message = app()->environment('local') ? $e->getMessage() : __('general.something_went_wrong');
            $tempCode = $e->getCode();
            $code = ($tempCode != 0) && is_int($tempCode) ? $tempCode : 500;
            return ApiResponse::error(null, $message, $code);
        });
    })->create();
