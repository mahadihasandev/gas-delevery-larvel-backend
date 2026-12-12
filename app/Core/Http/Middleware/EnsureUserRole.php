<?php

namespace App\Core\Http\Middleware;

use App\Modules\Auth\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a route group to one or more roles and blocks deactivated accounts immediately
 * (even if they still hold a valid token or session).
 *
 * Usage: ->middleware('role:admin') or ->middleware('role:admin,manager')
 */
class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowedRoles = array_map(static fn (string $r) => UserRole::from($r), $roles);

        if ($user === null || ! in_array($user->role, $allowedRoles, true)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have access to this area.');
        }

        if (! $user->is_active) {
            if ($request->expectsJson()) {
                $user->currentAccessToken()?->delete();
            }

            abort(Response::HTTP_FORBIDDEN, 'Your account has been deactivated.');
        }

        return $next($request);
    }
}
