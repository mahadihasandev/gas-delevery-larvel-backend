<?php

namespace App\Core\Exceptions;

use App\Models\ApiErrorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Persists sanitized API & server errors into PostgreSQL so Vercel serverless
 * deployments expose an always-available Chrome-dark error console at `/`.
 * Never throws: any storage failure is silently ignored so API responses stay intact.
 */
final class ApiErrorRecorder
{
    private const REQUEST_ATTR_RECORDED = '_api_error_log_recorded';

    private const MAX_RETAINED_LOGS = 250;

    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'access_token',
        'refresh_token',
        'id_token',
        'fcm_token',
        'authorization',
        'secret',
        'api_key',
        'key',
    ];

    public static function record(
        Throwable $exception,
        Request $request,
        int $statusCode,
        ?string $overrideMessage = null
    ): void {
        if ($request->attributes->get(self::REQUEST_ATTR_RECORDED) === true) {
            return;
        }

        // Skip noisy favicon/robots probes from bots
        $trimmedPath = ltrim($request->path(), '/');
        if (in_array($trimmedPath, ['favicon.ico', 'robots.txt'], true)) {
            return;
        }

        $request->attributes->set(self::REQUEST_ATTR_RECORDED, true);

        try {
            $user = $request->user();
            $level = $statusCode >= 500 ? 'error' : 'warning';
            $rawMessage = trim($overrideMessage ?? $exception->getMessage());
            if ($rawMessage === '') {
                $rawMessage = class_basename($exception);
            }

            $validationErrors = $exception instanceof ValidationException
                ? $exception->errors()
                : null;

            $relativeFile = self::shortenPath($exception->getFile());
            $trace = $statusCode >= 500 || ! ($exception instanceof ValidationException)
                ? self::formatTrace($exception)
                : null;

            ApiErrorLog::query()->create([
                'level' => $level,
                'status_code' => $statusCode,
                'method' => strtoupper(Str::limit($request->method(), 12, '')),
                'path' => '/'.$trimmedPath,
                'url' => Str::limit($request->fullUrl(), 1500, '...'),
                'exception_class' => Str::limit($exception::class, 255, ''),
                'message' => Str::limit($rawMessage, 4000, '...'),
                'file' => $relativeFile !== null ? Str::limit($relativeFile, 500, '') : null,
                'line' => $exception->getLine() > 0 ? $exception->getLine() : null,
                'trace' => $trace,
                'validation_errors' => $validationErrors,
                'request_payload' => self::sanitizePayload($request->all()),
                'user_id' => $user?->getAuthIdentifier(),
                'user_role' => is_object($user) && isset($user->role) ? (string) $user->role : null,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                'created_at' => now(),
            ]);

            self::pruneOldLogs();
        } catch (Throwable) {
            // Never allow error recording to break the primary HTTP response
        }
    }

    private static function pruneOldLogs(): void
    {
        $cutoffId = ApiErrorLog::query()
            ->orderByDesc('id')
            ->skip(self::MAX_RETAINED_LOGS)
            ->value('id');

        if ($cutoffId !== null) {
            ApiErrorLog::query()->where('id', '<=', $cutoffId)->delete();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private static function sanitizePayload(array $payload, int $depth = 0): ?array
    {
        if ($payload === []) {
            return null;
        }

        if ($depth > 4) {
            return ['_truncated' => true];
        }

        $clean = [];
        foreach ($payload as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (self::isSensitiveKey($lowerKey)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = self::sanitizePayload($value, $depth + 1) ?? [];
                continue;
            }

            if (is_string($value)) {
                if (str_starts_with($value, 'data:image/') || $lowerKey === 'image_data' || $lowerKey === 'avatar_data') {
                    $clean[$key] = '[IMAGE DATA OMITTED: '.strlen($value).' bytes]';
                } else {
                    $clean[$key] = Str::limit($value, 400, '...');
                }
                continue;
            }

            if (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = '['.get_debug_type($value).']';
            }
        }

        return $clean;
    }

    private static function isSensitiveKey(string $key): bool
    {
        foreach (self::REDACTED_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }

    private static function shortenPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $path);
        $base = str_replace('\\', '/', base_path()).'/';

        return str_starts_with($normalized, $base)
            ? substr($normalized, strlen($base))
            : $normalized;
    }

    private static function formatTrace(Throwable $exception): ?string
    {
        $frames = $exception->getTrace();
        if ($frames === []) {
            return null;
        }

        $lines = [];
        foreach (array_slice($frames, 0, 35) as $idx => $frame) {
            $file = isset($frame['file']) ? self::shortenPath((string) $frame['file']) : '[internal]';
            $line = isset($frame['line']) ? ':'.$frame['line'] : '';
            $call = ($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? 'closure').'()';
            $lines[] = sprintf('#%d %s%s — %s', $idx, $file, $line, $call);
        }

        return Str::limit(implode("\n", $lines), 16000, "\n... (truncated)");
    }
}
