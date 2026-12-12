<?php

use App\Core\Exceptions\ApiExceptionRenderer;
use App\Core\Exceptions\BusinessRuleException;
use App\Core\Http\Middleware\EnsurePermission;
use App\Core\Http\Middleware\EnsureUserRole;
use App\Core\Http\Middleware\ForceJsonResponse;
use App\Core\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);

        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserRole::class,
            'permission' => EnsurePermission::class,
        ]);

        $middleware->throttleApi('api');

        // Unauthenticated dashboard visitors go to the admin login page
        $middleware->redirectGuestsTo(fn (Request $request) => $request->expectsJson() ? null : route('admin.login'));
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            return $user !== null && $user->canAccessDashboard()
                ? route($user->firstPermittedDashboardRoute())
                : route('admin.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof BusinessRuleException && ! $request->is('api/*') && ! $request->expectsJson()) {
                return back()->withInput()->with('error', $e->getMessage());
            }

            return ApiExceptionRenderer::render($e, $request);
        });
    })->create();
