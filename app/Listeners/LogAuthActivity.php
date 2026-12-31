<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

/** Login, logout, dan login gagal staf (atau percobaan di halaman login admin) masuk audit log. */
class LogAuthActivity
{
    public function onLogin(Login $event): void
    {
        if ($this->isStaff($event->user)) {
            ActivityLog::record('auth.login', 'Masuk ke panel admin', null, [], $event->user);
        }
    }

    public function onLogout(Logout $event): void
    {
        if ($this->isStaff($event->user)) {
            ActivityLog::record('auth.logout', 'Keluar dari panel admin', null, [], $event->user);
        }
    }

    public function onFailed(Failed $event): void
    {
        $adminPage = (! app()->runningInConsole() || app()->runningUnitTests()) && request()->is('admin', 'admin/*');

        if ($adminPage || $this->isStaff($event->user)) {
            ActivityLog::record(
                'auth.gagal',
                'Login gagal',
                null,
                ['email' => (string) ($event->credentials['email'] ?? '')],
                $event->user instanceof User ? $event->user : null
            );
        }
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Failed::class => 'onFailed',
        ];
    }

    private function isStaff(mixed $user): bool
    {
        return $user instanceof User && $user->role === 'admin';
    }
}