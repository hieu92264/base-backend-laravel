<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

trait ApiResponse
{
    protected function success(
        mixed $data = null,
        string $message = 'Request successful.',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => array_merge($this->defaultMeta(), $meta),
        ], $status);
    }

    protected function error(
        string $message = 'Request failed.',
        int $status = 400,
        mixed $errors = null,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'meta' => array_merge($this->defaultMeta(), $meta),
        ], $status);
    }

    protected function paginate(
        LengthAwarePaginator|ResourceCollection $resource,
        string $message = 'Data fetched successfully.',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        if ($resource instanceof ResourceCollection) {
            $paginated = $resource->resource;

            if (! $paginated instanceof LengthAwarePaginator) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => $resource,
                    'meta' => array_merge($this->defaultMeta(), $meta),
                ], $status);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $resource->collection,
                'meta' => array_merge($this->defaultMeta(), [
                    'pagination' => $this->paginationMeta($paginated),
                ], $meta),
            ], $status);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource->items(),
            'meta' => array_merge($this->defaultMeta(), [
                'pagination' => $this->paginationMeta($resource),
            ], $meta),
        ], $status);
    }

    protected function resource(
        JsonResource $resource,
        string $message = 'Data fetched successfully.',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource,
            'meta' => array_merge($this->defaultMeta(), $meta),
        ], $status);
    }

    protected function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
        array $meta = []
    ): JsonResponse {
        return $this->success($data, $message, 201, $meta);
    }

    protected function updated(
        mixed $data = null,
        string $message = 'Resource updated successfully.',
        array $meta = []
    ): JsonResponse {
        return $this->success($data, $message, 200, $meta);
    }

    protected function deleted(
        string $message = 'Resource deleted successfully.',
        array $meta = []
    ): JsonResponse {
        return $this->success(null, $message, 200, $meta);
    }

    protected function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    protected function validationError(
        mixed $errors,
        string $message = 'Validation failed.',
        array $meta = []
    ): JsonResponse {
        return $this->error($message, 422, $errors, $meta);
    }

    protected function unauthorized(
        string $message = 'Unauthorized.',
        mixed $errors = null,
        array $meta = []
    ): JsonResponse {
        return $this->error($message, 401, $errors, $meta);
    }

    protected function forbidden(
        string $message = 'Forbidden.',
        mixed $errors = null,
        array $meta = []
    ): JsonResponse {
        return $this->error($message, 403, $errors, $meta);
    }

    protected function notFound(
        string $message = 'Resource not found.',
        mixed $errors = null,
        array $meta = []
    ): JsonResponse {
        return $this->error($message, 404, $errors, $meta);
    }

    protected function serverError(
        string $message = 'Internal server error.',
        mixed $errors = null,
        array $meta = []
    ): JsonResponse {
        return $this->error($message, 500, $errors, $meta);
    }

    protected function defaultMeta(): array
    {
        return [
            'timestamp' => now()->toIso8601String(),
            'url' => request()->fullUrl(),
        ];
    }

    protected function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'count' => $paginator->count(),
            'has_more_pages' => $paginator->hasMorePages(),
        ];
    }
}
