<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Mengubah semua galat pada rute api/* menjadi envelope JSON yang seragam.
 * Mengembalikan null untuk permintaan non-API, sehingga halaman web tidak terpengaruh.
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return ApiEnvelope::json(
                false,
                $e->validator->errors()->first() ?: 'Data yang dikirim tidak valid.',
                null,
                422,
                ['errors' => $e->errors()]
            );
        }

        if ($e instanceof AuthenticationException) {
            return ApiEnvelope::json(false, 'Silakan login terlebih dahulu.', null, 401);
        }

        if ($e instanceof AuthorizationException) {
            return ApiEnvelope::json(false, 'Anda tidak memiliki akses.', null, 403);
        }

        if ($e instanceof HttpExceptionInterface) {
            $code = $e->getStatusCode();

            $message = match ($code) {
                401     => 'Silakan login terlebih dahulu.',
                403     => $e->getMessage() !== '' ? $e->getMessage() : 'Anda tidak memiliki akses.',
                404     => 'Endpoint atau data tidak ditemukan.',
                405     => 'Metode permintaan tidak diizinkan.',
                419     => 'Sesi kedaluwarsa. Silakan ulangi.',
                429     => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
                default => $e->getMessage() !== '' ? $e->getMessage() : 'Terjadi kesalahan.',
            };

            return ApiEnvelope::json(false, $message, null, $code, [], $e->getHeaders());
        }

        $debug = (bool) config('app.debug');

        return ApiEnvelope::json(
            false,
            $debug ? $e->getMessage() : 'Terjadi kesalahan pada server.',
            null,
            500,
            $debug ? ['exception' => get_class($e), 'file' => $e->getFile(), 'line' => $e->getLine()] : []
        );
    }
}
