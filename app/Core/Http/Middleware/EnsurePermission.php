<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces fine-grained permissions assigned to an account from the Admin Permission Manager.
 *
 * Usage: ->middleware('permission:orders.assign') or ->middleware('permission:orders.view,orders.create')
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active) {
            abort(Response::HTTP_FORBIDDEN, 'Your account is not authorized to perform this action.');
        }

        if (! $user->hasAnyPermission($permissions)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
