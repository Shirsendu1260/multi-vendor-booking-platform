<?php

use App\Http\Controllers\Admin\VendorProfileController as AdminVendorProfileController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\ServiceController as CustomerServiceController;
use App\Http\Controllers\Customer\VendorProfileController as CustomerVendorProfileController;
use App\Http\Controllers\Vendor\ServiceController as VendorServiceController;
use App\Http\Controllers\Vendor\SlotController as VendorSlotController;
use App\Http\Middleware\EnsureAccessToken;
use App\Libraries\ApiResponse;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Slot;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function() {
    // Test routes
    Route::get('ping', function() {
        return ApiResponse::success(null, 'Hello, world!', 200);
    });

    // Auth related routes
    Route::prefix('auth')->group(function() {
        // Public routes
        Route::middleware('throttle:20,1')->group(function() { // rate limit: 20 attempts per 1 minute
            Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
            Route::post('/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        });

        Route::middleware('throttle:5,1')->group(function() { // 5 requests per minute
            Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgotPassword');
            Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('auth.resetPassword');
        });
    });

    // Public service browsing routes
    // No policy check needed here. Public viewing don't have a logged-in user, so a policy would block them.
    // The service must only return active services to the public.
    Route::prefix('services')->group(function() {
        Route::get('/', [CustomerServiceController::class, 'index'])
            ->name('services.index');
        Route::get('/{service:uuid}', [CustomerServiceController::class, 'show'])
            ->whereUuid('service')
            ->name('services.show');
    });

    // Authenticated routes
    // Everything inside this group needs a real access token. The EnsureAccessToken
    // middleware is important here. Refresh tokens are signed with the same secret,
    // so without this check a refresh token could be sent as a Bearer token.
    Route::middleware(['auth:api', EnsureAccessToken::class, 'throttle:30,1'])->group(function() {
        // Profile and session routes stay under /auth because they are about the signed-in user.
        Route::prefix('auth')->group(function() {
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
        });

        // Customer-facing vendor profile routes
        Route::prefix('vendor-profile')->group(function() {
            Route::post('/apply', [CustomerVendorProfileController::class, 'apply'])
                ->can('apply', VendorProfile::class) // no row exists yet, so this just checks role == customer
                ->name('vendorProfile.apply');
            Route::get('/', [CustomerVendorProfileController::class, 'viewOwn'])
                // skipped the policy check here, controller fetches the row for Auth::id()
                ->name('vendorProfile.viewOwn');
        });

        // Customer booking routes
        Route::prefix('customer')->group(function() {
            Route::prefix('bookings')->group(function() {
                Route::post('/', [CustomerBookingController::class, 'store'])
                    ->can('create', Booking::class)
                    ->name('customer.bookings.store');
                Route::post('/{booking:uuid}/pay', [CustomerBookingController::class, 'pay'])
                    ->middleware('can:pay,booking')
                    ->whereUuid('booking')
                    ->name('customer.bookings.pay');
            });
        });

        // Vendor service and slot management routes
        Route::prefix('vendor')->group(function() {
            Route::prefix('services')->group(function() {
                Route::get('/', [VendorServiceController::class, 'index'])
                    ->can('viewAny', Service::class)
                    ->name('vendor.services.index');
                Route::post('/', [VendorServiceController::class, 'store'])
                    ->can('create', Service::class)
                    ->name('vendor.services.store');
                Route::get('/{service:uuid}', [VendorServiceController::class, 'show'])
                    ->middleware('can:view,service')
                    ->whereUuid('service')
                    ->withTrashed()
                    ->name('vendor.services.show');
                Route::patch('/{service:uuid}', [VendorServiceController::class, 'update'])
                    ->middleware('can:update,service')
                    ->whereUuid('service')
                    ->name('vendor.services.update');
                Route::delete('/{service:uuid}', [VendorServiceController::class, 'destroy'])
                    ->middleware('can:delete,service')
                    ->whereUuid('service')
                    ->name('vendor.services.destroy');
                Route::put('/{service:uuid}/restore', [VendorServiceController::class, 'restore'])
                    ->middleware('can:restore,service')
                    ->whereUuid('service')
                    ->withTrashed()
                    ->name('vendor.services.restore');
                Route::patch('/{service:uuid}/active', [VendorServiceController::class, 'toggleActive'])
                    ->middleware('can:toggleActive,service')
                    ->whereUuid('service')
                    ->name('vendor.services.toggleActive');
                Route::get('/{service:uuid}/slots', [VendorSlotController::class, 'index'])
                    // same as create: [Slot::class, 'service'] passes the {service} from the URL to the policy
                    ->can('viewAny', [Slot::class, 'service'])
                    ->whereUuid('service')
                    ->name('vendor.serviceSlots.index');
                Route::post('/{service:uuid}/slots', [VendorSlotController::class, 'store'])
                    // [Slot::class, 'service'] tells Laravel to use SlotPolicy and pass the {service} from the URL
                    // so SlotPolicy::create($user, $service) can check the service belongs to this vendor
                    ->can('create', [Slot::class, 'service'])
                    ->whereUuid('service')
                    ->name('vendor.serviceSlots.store');
            });

            Route::patch('/slots/{slot:uuid}', [VendorSlotController::class, 'update'])
                ->middleware('can:update,slot')
                ->whereUuid('slot')
                ->name('vendor.slots.update');
            Route::delete('/slots/{slot:uuid}', [VendorSlotController::class, 'destroy'])
                ->middleware('can:delete,slot')
                ->whereUuid('slot')
                ->name('vendor.slots.destroy');
            Route::put('/slots/{slot:uuid}/restore', [VendorSlotController::class, 'restore'])
                ->middleware('can:restore,slot')
                ->whereUuid('slot')
                ->withTrashed()
                ->name('vendor.slots.restore');
        });

        // Admin related routes
        // 'access-admin-api-routes' gate blocks anyone who isn't an admin before they even reach /admin
        // The policy checks then handle the individual row rules
        Route::middleware(['can:access-admin-api-routes'])->prefix('admin')->group(function() {
            // All vendor-profile management routes share this prefix, so the
            // resource path stays separate from any future admin resources.
            Route::prefix('vendor-profiles')->group(function() {
                Route::get('/', [AdminVendorProfileController::class, 'index'])
                    ->can('viewAny', VendorProfile::class) // listing everything, no specific row to check against
                    ->name('admin.vendorProfiles.index');
                Route::get('/{vendorProfile}', [AdminVendorProfileController::class, 'show'])
                    ->middleware('can:view,vendorProfile') // {vendorProfile} resolves to the real row, applied 'view' rule
                    ->name('admin.vendorProfiles.show');
                Route::get('/{vendorProfile}/government-id', [AdminVendorProfileController::class, 'governmentId'])
                    ->middleware('can:viewGovernmentId,vendorProfile') // both admin tiers may see the signed document URL
                    ->name('admin.vendorProfiles.governmentId');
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
                    ->withTrashed() // restore must be able to find a soft-deleted profile by its id
                    ->name('admin.vendorProfiles.restore');
            });
        });
    });
});
