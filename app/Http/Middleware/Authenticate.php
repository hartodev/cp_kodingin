<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Ke mana tamu diarahkan saat membuka halaman yang butuh login.
     * Proyek ini tidak punya rute bernama "login"; yang ada auth.login dan admin.login.
     * API (api/*) tidak diarahkan, melainkan dibalas 401 JSON.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }

        return $request->is('admin', 'admin/*') ? route('admin.login') : route('auth.login');
    }
}