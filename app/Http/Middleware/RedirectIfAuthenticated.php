<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Pengguna yang sudah login dan membuka halaman tamu (login, daftar, lupa password)
     * diarahkan ke dashboard sesuai perannya: admin ke /admin, lainnya ke /dashboard.
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $role = Auth::guard($guard)->user()->role ?? null;
                $target = $role === 'admin' ? 'admin.dashboard' : 'user.dashboard';

                return redirect(Route::has($target) ? route($target) : url('/'));
            }
        }

        return $next($request);
    }
}