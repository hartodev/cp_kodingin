<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class Authenticate extends Middleware
{
    /**
     * Request API yang belum login selalu dijawab JSON 401,
     * walaupun klien tidak mengirim header Accept: application/json.
     */
    protected function unauthenticated($request, array $guards)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            abort(response()->json([
                'success' => false,
                'message' => 'Sesi berakhir atau belum login. Silakan masuk kembali.',
            ], 401));
        }

        parent::unauthenticated($request, $guards);
    }

    /**
     * Arahkan request web ke halaman login yang benar-benar ada.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return null;
        }

        foreach (['admin.login', 'login', 'auth.login', 'user.login'] as $name) {
            if (Route::has($name)) {
                return route($name);
            }
        }

        return url('/');
    }
}