<?php

namespace App\Http\Middleware;

use App\Support\ApiEnvelope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin API hanya untuk pengguna ber-role admin (token user biasa ditolak). */
class EnsureApiAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiEnvelope::json(false, 'Silakan login terlebih dahulu.', null, 401);
        }

        $tokenAllowed = ! method_exists($user, 'tokenCan') || $user->tokenCan('admin');

        if ($user->role !== 'admin' || ! $tokenAllowed) {
            return ApiEnvelope::json(false, 'Hanya admin yang dapat mengakses endpoint ini.', null, 403);
        }

        return $next($request);
    }
}
