<?php

namespace App\Providers;

use App\Models\User;
use App\UserRoleEnum;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // defines the rules for a rate limiter named 'api'
        RateLimiter::for('api', function(Request $request) {
            return Limit::perMinute(30)
                ->by($request->user() ? $request->user()->id : $request->ip());
                // count separately per user if he/she logged in, else count per IP. So a user calling the API doesn't eat 
                // into another user's limit..
        });

        // For permission: can the authenticated user access the admin api routes at all,
        // regardless of which specific resource they're touching
        // We can then use it as route middleware: Route::middleware(['can:access-admin-api-routes'])
        // if the user is customer or vendor in the ongoing request, they will blocked (403 forbidden) to access the route
        // Here, 'can' is Laravel's built-in 'Authorize' middleware, aliased to 'can'
        // It also have a dedicated helper function named can()
        Gate::define('access-admin-api-routes', function(User $user) {
            return in_array($user->role, [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::STAFF_ADMIN]);
        });
    }
}
