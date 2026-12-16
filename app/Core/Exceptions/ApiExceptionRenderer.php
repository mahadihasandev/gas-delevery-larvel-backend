<?php

namespace App\Core\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Single centralized exception renderer & error-console recorder.
 * - For `/api/*` and JSON requests: persists sanitized error details to `api_error_logs`
 *   and returns Android-compatible JSON envelopes without leaking internal traces.
 * - For browser requests: persists the error and renders a Chrome-dark-mode Blade error page.
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $exception, Request $request): ?Response
    {
        $isApiOrJson = $request->is('api/*') || $request->expectsJson();

        [$status, $publicMessage, $validationErrors] = self::classify($exception);

        ApiErrorRecorder::record($exception, $request, $status);

        if ($isApiOrJson) {
            if ($validationErrors !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $publicMessage,
                    'errors' => $validationErrors,
                ], $status);
            }

            return response()->json([
                'success' => false,
                'message' => $publicMessage,
            ], $status);
        }

        // Browser error page in Chrome Dark Mode
        $title = Response::$statusTexts[$status] ?? 'Application Error';
        $relativeFile = str_replace(str_replace('\\', '/', base_path()).'/', '', str_replace('\\', '/', $exception->getFile()));
        $location = $exception->getFile() !== ''
            ? $relativeFile.($exception->getLine() > 0 ? ':'.$exception->getLine() : '')
            : null;

        return response()->view('errors.http-error', [
            'statusCode' => $status,
            'title' => $title,
            'method' => strtoupper($request->method()),
            'path' => '/'.ltrim($request->path(), '/'),
            'exceptionClass' => $exception::class,
            'message' => $exception->getMessage() ?: $publicMessage,
            'location' => $location,
        ], $status);
    }

    /**
     * @return array{0: int, 1: string, 2: array<string, mixed>|null}
     */
    private static function classify(Throwable $exception): array
    {
        if ($exception instanceof ValidationException) {
            return [
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $exception->getMessage() ?: 'The given data was invalid.',
                $exception->errors(),
            ];
        }

        if ($exception instanceof BusinessRuleException) {
            return [Response::HTTP_UNPROCESSABLE_ENTITY, $exception->getMessage(), null];
        }

        if ($exception instanceof AuthenticationException) {
            return [Response::HTTP_UNAUTHORIZED, 'Unauthenticated.', null];
        }

        if ($exception instanceof AuthorizationException) {
            return [Response::HTTP_FORBIDDEN, $exception->getMessage() ?: 'Forbidden.', null];
        }

        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return [Response::HTTP_NOT_FOUND, 'Resource not found.', null];
        }

        if ($exception instanceof TooManyRequestsHttpException) {
            return [Response::HTTP_TOO_MANY_REQUESTS, 'Too many requests. Please slow down.', null];
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $message = $status >= 500 && ! config('app.debug')
                ? 'Server error. Please try again later.'
                : ($exception->getMessage() ?: Response::$statusTexts[$status] ?? 'Request error.');

            return [$status, $message, null];
        }

        $message = config('app.debug')
            ? ($exception->getMessage() ?: 'Internal server error.')
            : 'Internal server error.';

        return [Response::HTTP_INTERNAL_SERVER_ERROR, $message, null];
    }
}
