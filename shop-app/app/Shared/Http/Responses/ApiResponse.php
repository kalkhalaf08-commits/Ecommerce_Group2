<?php

declare(strict_types=1);

namespace App\Shared\Http\Responses;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

trait ApiResponse
{
    public static function success(string $message = 'OK', int $status = 200, mixed $data = null): JsonResponse
    {
        return self::envelope(true, $message, [
            'status' => $status,
            'data' => $data,
        ]);
    }

    public static function error(string $message, int $status = 400, mixed $data = null, ?string $errorCode = null): JsonResponse
    {
        return self::envelope(false, $message, [
            'status' => $status,
            'data' => $data,
            'error_code' => $errorCode,
        ]);
    }



    /**
     * @param class-string<JsonResource> $resourceClass
     */
    protected static function paginated(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        string $message = 'OK'
    ): JsonResponse {

        $items = $resourceClass::collection(
            $paginator->getCollection()
        )->resolve(request());
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],

        ], 200);
    }

    private static function envelope(bool $ok, string $message, array $options): JsonResponse
    {
        $status = $options['status'];
        $data = $options['data'];

        if ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }
        return new JsonResponse(
            [
                'status' => $ok ? 'success' : 'error',
                'message' => $message,
                'data' => $data,
                ...(($options['error_code'] ?? null) !== null
                    ? ['error_code' => $options['error_code']]
                    : []),
            ],
            $status,
        );
    }
}
