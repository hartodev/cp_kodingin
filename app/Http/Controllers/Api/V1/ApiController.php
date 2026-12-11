<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiEnvelope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    protected function ok(mixed $data = null, string $message = 'OK', int $code = 200): JsonResponse
    {
        return ApiEnvelope::json(true, $message, $data, $code);
    }

    protected function created(mixed $data = null, string $message = 'Berhasil dibuat.'): JsonResponse
    {
        return ApiEnvelope::json(true, $message, $data, 201);
    }

    protected function fail(string $message, int $code = 422, array $extra = []): JsonResponse
    {
        return ApiEnvelope::json(false, $message, null, $code, $extra);
    }

    /**
     * Bentuk sama dengan paginate() Laravel (current_page, data, last_page, per_page, total),
     * dibungkus dalam envelope, seperti yang dibaca Pagination Model di Flutter.
     *
     * @param class-string<\Illuminate\Http\Resources\Json\JsonResource> $resourceClass
     */
    protected function paginated(LengthAwarePaginator $paginator, string $resourceClass, string $message = 'OK'): JsonResponse
    {
        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $resourceClass::collection($paginator->getCollection())->resolve(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ], $message);
    }

    protected function userId(Request $request): ?int
    {
        return $request->user()?->id;
    }
}
