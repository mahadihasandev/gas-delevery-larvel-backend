<?php

namespace App\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ApiErrorLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Serves the Chrome-dark-mode API Error & Diagnostics Console at `/` for browsers
 * while preserving clean JSON health status for JSON clients (`Accept: application/json`).
 */
class ApiErrorConsoleController extends Controller
{
    public function index(Request $request): Response|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'service' => config('gasdelivery.business_name', 'Gas Delivery').' API',
                'status' => 'ok',
            ]);
        }

        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));

        $dbConnected = false;
        $dbLatencyMs = null;
        $dbError = null;
        $tableReady = false;
        $logs = collect();
        $stats = [
            'total' => 0,
            'server_5xx' => 0,
            'client_4xx' => 0,
            'last_24h' => 0,
        ];

        $startedAt = microtime(true);

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
            $dbConnected = true;
            $dbLatencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            $tableReady = Schema::hasTable('api_error_logs');

            if ($tableReady) {
                $stats = [
                    'total' => ApiErrorLog::query()->count(),
                    'server_5xx' => ApiErrorLog::query()->where('status_code', '>=', 500)->count(),
                    'client_4xx' => ApiErrorLog::query()->whereBetween('status_code', [400, 499])->count(),
                    'last_24h' => ApiErrorLog::query()->where('created_at', '>=', now()->subDay())->count(),
                ];

                $query = ApiErrorLog::query()->orderByDesc('id');

                match ($filter) {
                    '5xx' => $query->where('status_code', '>=', 500),
                    '4xx' => $query->whereBetween('status_code', [400, 499]),
                    '422' => $query->where('status_code', 422),
                    'auth' => $query->whereIn('status_code', [401, 403]),
                    default => null,
                };

                if ($search !== '') {
                    $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                    $query->where(function ($q) use ($like, $search): void {
                        $q->where('path', 'like', $like)
                            ->orWhere('message', 'like', $like)
                            ->orWhere('exception_class', 'like', $like)
                            ->orWhere('file', 'like', $like)
                            ->orWhere('method', 'like', $like);

                        if (ctype_digit($search)) {
                            $q->orWhere('status_code', (int) $search);
                        }
                    });
                }

                $logs = $query->limit(100)->get();
            }
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        return response()->view('errors.console', [
            'serviceName' => config('gasdelivery.business_name', 'Gas Delivery'),
            'environment' => (string) config('app.env', 'production'),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'timezone' => 'Asia/Dhaka',
            'dbConnected' => $dbConnected,
            'dbLatencyMs' => $dbLatencyMs,
            'dbError' => $dbError,
            'tableReady' => $tableReady,
            'stats' => $stats,
            'logs' => $logs,
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    public function clear(Request $request): RedirectResponse
    {
        try {
            if (Schema::hasTable('api_error_logs')) {
                ApiErrorLog::query()->delete();
            }
        } catch (Throwable) {
            // Ignore DB errors during clear
        }

        return redirect()->route('root');
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            if (Schema::hasTable('api_error_logs')) {
                ApiErrorLog::query()->whereKey($id)->delete();
            }
        } catch (Throwable) {
            // Ignore DB errors during dismiss
        }

        return redirect()->route('root');
    }
}
