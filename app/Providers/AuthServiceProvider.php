<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    public function boot(): void
    {
        // Superadmin selalu diizinkan untuk semua izin (W0.3).
        Gate::before(function ($user, string $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('superadmin') ? true : null;
        });

        // Proyek ini tidak punya rute bernama "password.reset" (yang ada auth.password.reset
        // dan admin.password.reset), sehingga email reset bawaan Laravel akan galat.
        // Link di email diarahkan ke halaman reset yang sesuai role.
        ResetPassword::createUrlUsing(function ($user, string $token) {
            $route = $user->role === 'admin' ? 'admin.password.reset' : 'auth.password.reset';

            return route($route, [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
    }
}