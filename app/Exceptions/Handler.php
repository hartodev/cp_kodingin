<?php

namespace App\Exceptions;

use App\Support\ApiExceptionRenderer;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * Input yang tidak pernah disimpan ke session saat validasi gagal.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        // Semua galat di api/* -> envelope {status, message, data}.
        // Untuk halaman web, renderer mengembalikan null sehingga tampilan bawaan Laravel tetap dipakai.
        $this->renderable(function (Throwable $e, Request $request) {
            return ApiExceptionRenderer::render($e, $request);
        });
    }
}