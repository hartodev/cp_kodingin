<?php

namespace App\Http\Middleware;

use App\Support\ApiEnvelope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Cara pakai di route:
     *   Web : Route::middleware(['auth', 'role:admin'])->group(...)
     *   API : Route::middleware(['auth:sanctum', 'role:admin'])->group(...)
     *
     * Role yang tersedia (kolom role di tabel users): 'admin', 'user'.
     * Boleh lebih dari satu: role:admin,user
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $json = $request->is('api/*') || $request->expectsJson();

        // 1. Belum login
        if ($user === null) {
            if ($json) {
                return ApiEnvelope::json(false, 'Silakan login terlebih dahulu.', null, 401);
            }

            return redirect()->route($request->is('admin', 'admin/*') ? 'admin.login' : 'auth.login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        // 2. Role tidak sesuai
        if (! in_array($user->role, $roles, true)) {
            if ($json) {
                return ApiEnvelope::json(false, 'Kamu tidak memiliki akses ke halaman ini.', null, 403);
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}