<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Admin\VendorProfileController as AdminVendorProfileController;
use App\Http\Controllers\Customer\VendorProfileController as CustomerVendorProfileController;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function() {
    // Test routes
    Route::get('ping', function() {
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Hello, world!'
        ]);
    });

    // Auth related routes
    Route::prefix('auth')->group(function() {
        // Public routes
        Route::middleware('throttle:20,1')->group(function() { // rate limit: 20 attempts per 1 minute
            Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
            Route::post('/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        });

        Route::middleware('throttle:5,1')->group(function() {
            Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgotPassword');
            Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('auth.resetPassword');
        });

        // Authenticated routes
        Route::middleware(['auth:api', 'throttle:30,1'])->group(function() {
            Route::prefix('profile')->group(function() {
                Route::get('/', [ProfileController::class, 'getProfile'])->name('auth.profile.getProfile');
                Route::put('/', [ProfileController::class, 'updateProfile'])->name('auth.profile.updateProfile');
                Route::put('/password', [ProfileController::class, 'changePassword'])->name('auth.profile.changePassword');

                Route::prefix('verify-email')->group(function() {
                    Route::post('/request', [ProfileController::class, 'verifyEmailRequest'])->name('auth.verifyEmailRequest');
                    Route::post('/confirm', [ProfileController::class, 'verifyEmailConfirm'])->name('auth.verifyEmailConfirm');
                });
            });

            Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::get('/sessions', [AuthController::class, 'activeSessions'])->name('auth.activeSessions');
            Route::delete('/sessions/{uuid}', [AuthController::class, 'revokeSession'])
                ->whereUuid('uuid') // checks 'uuid' param matches UUID format, if not then returns 404 automatically
                ->name('auth.revokeSession');

            // Customer-facing vendor profile routes
            Route::prefix('vendor-profile')->group(function() {
                Route::post('/apply', [CustomerVendorProfileController::class, 'apply'])
                    ->can('apply', VendorProfile::class) // no row exists yet, so this just checks role == customer
                    ->name('vendorProfile.apply');
                Route::get('/', [CustomerVendorProfileController::class, 'viewOwn'])
                    // skipped the policy here, controller just pulls the row for Auth::id(), nothing to authorize
                    ->name('vendorProfile.viewOwn');
            });

            // Admin related routes
            // 'access-admin-api-routes' gate blocks anyone who isn't an admin before they even reach /admin
            Route::middleware(['can:access-admin-api-routes'])->prefix('admin')->group(function() {
                Route::get('/', [AdminVendorProfileController::class, 'index'])
                    ->can('viewAny', VendorProfile::class) // listing everything, no specific row to check against
                    ->name('admin.vendorProfiles.index');
                Route::get('/{vendorProfile}', [AdminVendorProfileController::class, 'show'])
                    ->middleware('can:view,vendorProfile') // {vendorProfile} resolves to the real row, checked against that one, applied 'view' rule
                    ->name('admin.vendorProfiles.show');
                Route::put('/{vendorProfile}/approve', [AdminVendorProfileController::class, 'approve'])
                    ->middleware('can:approve,vendorProfile') // same as above, 'approve' rule this time
                    ->name('admin.vendorProfiles.approve');
                Route::put('/{vendorProfile}/reject', [AdminVendorProfileController::class, 'reject'])
                    ->middleware('can:reject,vendorProfile') // same as above, 'reject' rule this time
                    ->name('admin.vendorProfiles.reject');
                Route::delete('/{vendorProfile}', [AdminVendorProfileController::class, 'destroy'])
                    ->middleware('can:delete,vendorProfile') // same as above, 'delete' rule this time
                    ->name('admin.vendorProfiles.destroy');
                Route::put('/{vendorProfile}/restore', [AdminVendorProfileController::class, 'restore'])
                    ->middleware('can:restore,vendorProfile') // same as above, 'restore' rule this time
                    ->name('admin.vendorProfiles.restore');
            });
        });
    });
});