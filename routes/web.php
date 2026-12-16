<?php

use App\Core\Http\Controllers\ApiErrorConsoleController;
use App\Modules\Auth\Http\Controllers\EmailVerificationController;
use App\Modules\Catalog\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

// Chrome-dark-mode API Error & Diagnostics Console (returns JSON when Accept: application/json)
Route::get('/', [ApiErrorConsoleController::class, 'index'])->name('root');
Route::post('/errors/clear', [ApiErrorConsoleController::class, 'clear'])->name('errors.clear');
Route::post('/errors/{id}/delete', [ApiErrorConsoleController::class, 'destroy'])
    ->whereNumber('id')
    ->name('errors.destroy');

// Public cacheable media endpoints for serverless-stored uploaded images
Route::get('/media/banners/{banner}', [MediaController::class, 'banner'])->name('media.banner');
Route::get('/media/products/{product}', [MediaController::class, 'product'])->name('media.product');
Route::get('/media/categories/{category}', [MediaController::class, 'category'])->name('media.category');
Route::get('/media/users/{user}/avatar', [MediaController::class, 'userAvatar'])->name('media.user.avatar');

// Signed email verification link clicked from customer's email inbox
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
