<?php

use App\Modules\Auth\Http\Controllers\EmailVerificationController;
use App\Modules\Catalog\Http\Controllers\MediaController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

// Headless API root status endpoint (Blade web dashboard removed — Admin runs in Android app)
Route::get('/', function (): JsonResponse {
    return response()->json([
        'success' => true,
        'service' => config('gasdelivery.business_name', 'Gas Delivery').' API',
        'status' => 'ok',
    ]);
})->name('root');

// Public cacheable media endpoints for serverless-stored uploaded images
Route::get('/media/banners/{banner}', [MediaController::class, 'banner'])->name('media.banner');
Route::get('/media/products/{product}', [MediaController::class, 'product'])->name('media.product');
Route::get('/media/categories/{category}', [MediaController::class, 'category'])->name('media.category');
Route::get('/media/users/{user}/avatar', [MediaController::class, 'userAvatar'])->name('media.user.avatar');

// Signed email verification link clicked from customer's email inbox
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
