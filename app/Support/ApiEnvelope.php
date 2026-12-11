<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Satu-satunya pembuat respons JSON API, agar semua respons berbentuk {status, message, data}
 * (format yang dibaca Response Model di Flutter).
 */
final class ApiEnvelope
{
    private const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /**
     * @param array<string,mixed> $extra  kunci tambahan di tingkat atas (misalnya "errors")
     * @param array<string,string> $headers
     */
    public static function json(
        bool $status,
        string $message,
        mixed $data = null,
        int $code = 200,
        array $extra = [],
        array $headers = []
    ): JsonResponse {
        return response()->json(
            ['status' => $status, 'message' => $message, 'data' => $data] + $extra,
            $code,
            $headers,
            self::FLAGS
        );
    }
}
