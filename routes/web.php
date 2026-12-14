<?php

use App\Modules\Auth\Http\Controllers\Admin\AdminAuthController;
use App\Modules\Auth\Http\Controllers\EmailVerificationController;
use App\Modules\Catalog\Http\Controllers\Admin\BannerController;
use App\Modules\Catalog\Http\Controllers\Admin\BrandController;
use App\Modules\Catalog\Http\Controllers\Admin\CategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\PriceController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductController;
use App\Modules\Catalog\Http\Controllers\MediaController;
use App\Modules\Customer\Http\Controllers\Admin\CustomerController;
use App\Modules\Dashboard\Http\Controllers\Admin\DashboardController;
use App\Modules\Employee\Http\Controllers\Admin\EmployeeController;
use App\Modules\Order\Http\Controllers\Admin\OrderController;
use App\Modules\Payment\Http\Controllers\Admin\PaymentController;
use App\Modules\Rider\Http\Controllers\Admin\RiderController;
use App\Modules\Tracking\Http\Controllers\Admin\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'root'])->name('root');

// Public cacheable media endpoints for serverless-stored uploaded images
Route::get('/media/banners/{banner}', [MediaController::class, 'banner'])->name('media.banner');
Route::get('/media/products/{product}', [MediaController::class, 'product'])->name('media.product');
Route::get('/media/categories/{category}', [MediaController::class, 'category'])->name('media.category');
Route::get('/media/users/{user}/avatar', [MediaController::class, 'userAvatar'])->name('media.user.avatar');

// Signed email verification link clicked from customer's email inbox
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])
            ->middleware('throttle:auth')
            ->name('login.store');
    });

    // Dashboard access is restricted to Admin and Manager accounts; every section is gated by fine-grained permissions.
    Route::middleware(['auth', 'role:admin,manager'])->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Orders
        Route::get('/orders', [OrderController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])
            ->middleware('permission:orders.create')
            ->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])
            ->middleware('permission:orders.create')
            ->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->middleware('permission:orders.view')
            ->name('orders.show');
        Route::post('/orders/{order}/assign', [OrderController::class, 'assign'])
            ->middleware('permission:orders.assign')
            ->name('orders.assign');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->middleware('permission:orders.cancel')
            ->name('orders.cancel');

        // Live tracking
        Route::middleware('permission:tracking.view')->group(function (): void {
            Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
            Route::get('/tracking/data', [TrackingController::class, 'data'])->name('tracking.data');
        });

        // Today's prices
        Route::middleware('permission:prices.manage')->group(function (): void {
            Route::get('/prices', [PriceController::class, 'index'])->name('prices.index');
            Route::post('/prices', [PriceController::class, 'update'])->name('prices.update');
            Route::get('/prices/{product}', [PriceController::class, 'history'])->name('prices.history');
        });

        // Products
        Route::middleware('permission:products.manage')->group(function (): void {
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
            Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::patch('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
        });

        // Gas Brands
        Route::middleware('permission:brands.manage')->group(function (): void {
            Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
            Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
            Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
            Route::patch('/brands/{brand}/toggle', [BrandController::class, 'toggle'])->name('brands.toggle');
            Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
        });

        // Home Banners (managed live for Android app carousel)
        Route::middleware('permission:banners.manage')->group(function (): void {
            Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
            Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
            Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
            Route::patch('/banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle');
            Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');
        });

        // App Categories & Refill Accordions (managed live for Android Categories tab)
        Route::middleware('permission:categories.manage')->group(function (): void {
            Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::patch('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        });

        // Riders & Cash settlement (Viewing & settling controlled by permissions; creating/editing rider accounts is Admin-only!)
        Route::get('/riders', [RiderController::class, 'index'])
            ->middleware('permission:riders.view')
            ->name('riders.index');
        Route::middleware(['role:admin', 'permission:employees.manage'])->group(function (): void {
            Route::get('/riders/create', [RiderController::class, 'create'])->name('riders.create');
            Route::post('/riders', [RiderController::class, 'store'])->name('riders.store');
            Route::get('/riders/{rider}/edit', [RiderController::class, 'edit'])->name('riders.edit');
            Route::put('/riders/{rider}', [RiderController::class, 'update'])->name('riders.update');
            Route::patch('/riders/{rider}/password', [RiderController::class, 'resetPassword'])->name('riders.password');
            Route::patch('/riders/{rider}/toggle', [RiderController::class, 'toggleActive'])->name('riders.toggle');
        });
        Route::get('/riders/{rider}', [RiderController::class, 'show'])
            ->middleware('permission:riders.view')
            ->name('riders.show');
        Route::post('/riders/{rider}/settle', [RiderController::class, 'settleCash'])
            ->middleware('permission:riders.settle_cash')
            ->name('riders.settle');

        // Payments (bKash verification queue & history)
        Route::get('/payments', [PaymentController::class, 'index'])
            ->middleware('permission:payments.view')
            ->name('payments.index');
        Route::middleware('permission:payments.verify')->group(function (): void {
            Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
            Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        });

        // Customers (lookup must come before {customer})
        Route::get('/customers', [CustomerController::class, 'index'])
            ->middleware('permission:customers.view')
            ->name('customers.index');
        Route::get('/customers/lookup', [CustomerController::class, 'lookup'])
            ->middleware('permission:customers.view,orders.create')
            ->name('customers.lookup');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])
            ->middleware('permission:customers.view')
            ->name('customers.show');
        Route::middleware('permission:customers.edit')->group(function (): void {
            Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        });

        // Employees & Permission Manager (STRICTLY ADMIN-ONLY)
        Route::middleware(['role:admin', 'permission:employees.manage'])->group(function (): void {
            Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
            Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
            Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
            Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
            Route::patch('/employees/{employee}/toggle', [EmployeeController::class, 'toggleActive'])->name('employees.toggle');
            Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        });
    });
});
