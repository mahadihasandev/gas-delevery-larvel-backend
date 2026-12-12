<?php

namespace App\Core\Http\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * DRY API response helper matching the Android client's ApiResponse<T> envelope.
 */
trait ApiResponses
{
    protected function success(
        mixed $data = null,
        ?string $message = null,
        int $status = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function created(
        mixed $data = null,
        ?string $message = 'Created successfully.'
    ): JsonResponse {
        return $this->success($data, $message, Response::HTTP_CREATED);
    }

    /**
     * @param  class-string<\Illuminate\Http\Resources\Json\JsonResource>|null  $resource
     */
    protected function paginated(
        LengthAwarePaginator $paginator,
        ?string $resource = null,
        ?string $message = null
    ): JsonResponse {
        $items = $resource !== null
            ? $resource::collection($paginator->getCollection())
            : $paginator->items();

        return $this->success([
            'items' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], $message);
    }

    protected function error(
        string $message,
        int $status = Response::HTTP_BAD_REQUEST,
        array $errors = []
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
