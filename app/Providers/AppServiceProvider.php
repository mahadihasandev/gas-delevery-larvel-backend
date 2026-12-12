<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Auth\Contracts\GoogleIdTokenVerifier;
use App\Modules\Auth\Services\HttpGoogleIdTokenVerifier;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Models\Payment;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GoogleIdTokenVerifier::class, HttpGoogleIdTokenVerifier::class);
    }

    public function boot(): void
    {
        // Prevent N+1 lazy loading, silent attribute discarding, and missing attributes in dev/testing
        Model::shouldBeStrict(! $this->app->isProduction());

        // Block destructive migration commands in production
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Enforce strong password policy across all auth endpoints
        Password::defaults(function () {
            $rule = Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers();

            return $this->app->isProduction()
                ? $rule->uncompromised()
                : $rule;
        });

        $this->configureRateLimiting();

        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $todayStart = now()->startOfDay();

            $view->with('sidebarCounts', [
                'active_orders' => Order::query()->active()->count(),
                'pending_bkash' => Payment::query()->pendingBkash()->count(),
                'stale_prices' => Product::query()
                    ->active()
                    ->where(fn ($q) => $q->whereNull('price_updated_at')->orWhere('price_updated_at', '<', $todayStart))
                    ->count(),
                'riders_on_duty' => User::query()->riders()->active()->where('is_on_duty', true)->count(),
            ]);
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            $identifier = strtolower((string) ($request->input('phone') ?? $request->input('email') ?? 'guest'));

            return [
                Limit::perMinute(5)->by($identifier.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('orders', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        // App batches points every ~30s; this leaves generous headroom for retries
        RateLimiter::for('tracking', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
    }
}
