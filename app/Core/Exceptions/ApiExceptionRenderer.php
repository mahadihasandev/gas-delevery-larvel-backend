<?php

namespace App\Core\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Single centralized exception-to-JSON renderer for /api/* requests.
 * Ensures consistent Android-compatible error envelopes and prevents leaking
 * internal traces, file paths, or SQL details in production.
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        if ($exception instanceof ValidationException) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage() ?: 'The given data was invalid.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($exception instanceof BusinessRuleException) {
            return self::errorResponse($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($exception instanceof AuthenticationException) {
            return self::errorResponse('Unauthenticated.', Response::HTTP_UNAUTHORIZED);
        }

        if ($exception instanceof AuthorizationException) {
            return self::errorResponse($exception->getMessage() ?: 'Forbidden.', Response::HTTP_FORBIDDEN);
        }

        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return self::errorResponse('Resource not found.', Response::HTTP_NOT_FOUND);
        }

        if ($exception instanceof TooManyRequestsHttpException) {
            return self::errorResponse(
                'Too many requests. Please slow down.',
                Response::HTTP_TOO_MANY_REQUESTS
            );
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $message = $status >= 500 && ! config('app.debug')
                ? 'Server error. Please try again later.'
                : ($exception->getMessage() ?: Response::$statusTexts[$status] ?? 'Request error.');

            return self::errorResponse($message, $status);
        }

        $message = config('app.debug')
            ? ($exception->getMessage() ?: 'Internal server error.')
            : 'Internal server error.';

        return self::errorResponse($message, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    private static function errorResponse(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
