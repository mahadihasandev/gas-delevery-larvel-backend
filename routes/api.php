<?php

use App\Modules\Auth\Http\Controllers\CustomerAuthController;
use App\Modules\Auth\Http\Controllers\RiderAuthController;
use App\Modules\Auth\Http\Controllers\UnifiedAuthController;
use App\Modules\Catalog\Http\Controllers\ProductController;
use App\Modules\Customer\Http\Controllers\CustomerProfileController;
use App\Modules\Dashboard\Http\Controllers\Api\AdminDashboardApiController;
use App\Modules\Notification\Http\Controllers\DeviceTokenController;
use App\Modules\Order\Http\Controllers\CustomerOrderController;
use App\Modules\Order\Http\Controllers\RiderOrderController;
use App\Modules\Rider\Http\Controllers\RiderProfileController;
use App\Modules\System\Http\Controllers\HealthController;
use App\Modules\Tracking\Http\Controllers\RiderLocationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes: all prefixed with /api
|--------------------------------------------------------------------------
| Every response uses the envelope { success, message, data } (+ errors on 422).
*/

// Liveness probe for the app and load balancers
Route::get('/health', HealthController::class)->name('api.health');

Route::prefix('v1')->name('api.v1.')->group(function (): void {

    // ---- Public Storefront & Auth ---------------------------------------------
    Route::get('/catalog', [ProductController::class, 'catalog'])->name('catalog.index');

    // Unified Email + Password login (automatically detects Customer vs Rider)
    Route::post('/auth/login', [UnifiedAuthController::class, 'login'])
        ->middleware('throttle:auth')
        ->name('auth.login');

    // Customer Registration, Login & Google/Firebase Sign-In
    Route::prefix('customer/auth')->name('customer.auth.')->middleware('throttle:auth')->group(function (): void {
        Route::post('/register', [CustomerAuthController::class, 'register'])->name('register');
        Route::post('/login', [CustomerAuthController::class, 'login'])->name('login');
        Route::post('/google', [CustomerAuthController::class, 'google'])->name('google');
    });

    // Legacy / direct Rider phone login (kept for backward compatibility)
    Route::post('/rider/auth/login', [RiderAuthController::class, 'login'])
        ->middleware('throttle:auth')
        ->name('rider.login');

    // ---- Customer (token + role:customer) -------------------------------------
    Route::middleware(['auth:sanctum', 'role:customer'])
        ->prefix('customer')
        ->name('customer.')
        ->group(function (): void {
            Route::post('/auth/logout', [CustomerAuthController::class, 'logout'])->name('logout');
            Route::post('/auth/email/resend', [CustomerAuthController::class, 'resendVerification'])
                ->middleware('throttle:6,1')
                ->name('verification.resend');

            Route::get('/me', [CustomerProfileController::class, 'me'])->name('me');
            Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');

            Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
            Route::post('/orders', [CustomerOrderController::class, 'store'])
                ->middleware('throttle:orders')
                ->name('orders.store');
            Route::get('/orders/{code}', [CustomerOrderController::class, 'show'])->name('orders.show');
            Route::get('/orders/{code}/tracking', [CustomerOrderController::class, 'tracking'])->name('orders.tracking');
            Route::post('/orders/{code}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');
        });

    // ---- Rider (token + role:rider) -------------------------------------------
    Route::middleware(['auth:sanctum', 'role:rider'])
        ->prefix('rider')
        ->name('rider.')
        ->group(function (): void {
            Route::post('/auth/logout', [RiderAuthController::class, 'logout'])->name('logout');

            Route::get('/me', [RiderProfileController::class, 'me'])->name('me');
            Route::get('/summary/today', [RiderProfileController::class, 'summary'])->name('summary');
            Route::post('/duty/start', [RiderProfileController::class, 'startDuty'])->name('duty.start');
            Route::post('/duty/end', [RiderProfileController::class, 'endDuty'])->name('duty.end');

            Route::post('/locations', [RiderLocationController::class, 'store'])
                ->middleware('throttle:tracking')
                ->name('locations.store');

            Route::get('/orders', [RiderOrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{code}', [RiderOrderController::class, 'show'])->name('orders.show');
            Route::post('/orders/{code}/start', [RiderOrderController::class, 'start'])
                ->middleware('permission:delivery.accept')
                ->name('orders.start');
            Route::post('/orders/{code}/reject', [RiderOrderController::class, 'reject'])
                ->middleware('permission:delivery.accept')
                ->name('orders.reject');
            Route::post('/orders/{code}/deliver', [RiderOrderController::class, 'deliver'])
                ->middleware(['permission:delivery.complete', 'throttle:orders'])
                ->name('orders.deliver');
        });

    // ---- Admin & Manager Mobile Dashboard (token + role:admin,manager) -------
    Route::middleware(['auth:sanctum', 'role:admin,manager'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::post('/auth/logout', [AdminDashboardApiController::class, 'logout'])->name('logout');
            Route::get('/me', [AdminDashboardApiController::class, 'me'])->name('me');
            Route::put('/profile', [AdminDashboardApiController::class, 'updateProfile'])->name('profile.update');

            // Staff Account Management (strictly Admin-only)
            Route::middleware(['role:admin', 'permission:employees.manage'])->group(function (): void {
                Route::get('/accounts', [AdminDashboardApiController::class, 'accounts'])->name('accounts.index');
                Route::post('/accounts', [AdminDashboardApiController::class, 'storeAccount'])->name('accounts.store');
                Route::put('/accounts/{account}', [AdminDashboardApiController::class, 'updateAccount'])->name('accounts.update');
                Route::patch('/accounts/{account}/toggle', [AdminDashboardApiController::class, 'toggleAccount'])->name('accounts.toggle');
                Route::delete('/accounts/{account}', [AdminDashboardApiController::class, 'destroyAccount'])->name('accounts.destroy');
            });

            Route::get('/dashboard', [AdminDashboardApiController::class, 'overview'])
                ->middleware('permission:dashboard.view')
                ->name('dashboard');

            Route::get('/orders', [AdminDashboardApiController::class, 'orders'])
                ->middleware('permission:orders.view')
                ->name('orders.index');
            Route::post('/orders/{code}/assign', [AdminDashboardApiController::class, 'assignOrder'])
                ->middleware('permission:orders.assign')
                ->name('orders.assign');
            Route::post('/orders/{code}/cancel', [AdminDashboardApiController::class, 'cancelOrder'])
                ->middleware('permission:orders.cancel')
                ->name('orders.cancel');

            Route::get('/riders', [AdminDashboardApiController::class, 'riders'])
                ->middleware('permission:riders.view')
                ->name('riders.index');
            Route::post('/riders/{rider}/settle', [AdminDashboardApiController::class, 'settleRiderCash'])
                ->middleware('permission:riders.settle_cash')
                ->name('riders.settle');

            Route::get('/payments', [AdminDashboardApiController::class, 'payments'])
                ->middleware('permission:payments.view')
                ->name('payments.index');
            Route::post('/payments/{payment}/verify', [AdminDashboardApiController::class, 'verifyPayment'])
                ->middleware('permission:payments.verify')
                ->name('payments.verify');
            Route::post('/payments/{payment}/reject', [AdminDashboardApiController::class, 'rejectPayment'])
                ->middleware('permission:payments.verify')
                ->name('payments.reject');

            Route::get('/prices', [AdminDashboardApiController::class, 'prices'])
                ->middleware('permission:prices.manage')
                ->name('prices.index');
            Route::post('/prices', [AdminDashboardApiController::class, 'updatePrices'])
                ->middleware('permission:prices.manage')
                ->name('prices.update');

            Route::middleware('permission:products.manage')->group(function (): void {
                Route::get('/products', [AdminDashboardApiController::class, 'products'])->name('products.index');
                Route::post('/products', [AdminDashboardApiController::class, 'storeProduct'])->name('products.store');
                Route::put('/products/{product}', [AdminDashboardApiController::class, 'updateProduct'])->name('products.update');
                Route::patch('/products/{product}/toggle', [AdminDashboardApiController::class, 'toggleProduct'])->name('products.toggle');
            });

            Route::get('/tracking', [AdminDashboardApiController::class, 'tracking'])
                ->middleware('permission:tracking.view')
                ->name('tracking.index');

            Route::get('/customers', [AdminDashboardApiController::class, 'customers'])
                ->middleware('permission:customers.view')
                ->name('customers.index');
        });

    // ---- Shared (any signed-in user) -------------------------------------------
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/fcm-token', [DeviceTokenController::class, 'store'])->name('fcm.store');
        Route::delete('/fcm-token', [DeviceTokenController::class, 'destroy'])->name('fcm.destroy');
    });
});
