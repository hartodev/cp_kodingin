<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\RinovaRoles;
use Illuminate\Console\Command;
use Spatie\Permission\PermissionRegistrar;

class RinovaRolesCommand extends Command
{
    protected $signature = 'rinova:roles
        {--sync : Buat peran dan izin yang belum ada, lalu beri peran ke akun lama}
        {--reset : Kembalikan izin SEMUA peran ke bawaan (menimpa perubahan dari panel)}
        {--user= : Email akun yang mau diubah perannya}
        {--assign= : Peran yang ditambahkan ke akun (--user wajib)}
        {--remove= : Peran yang dicabut dari akun (--user wajib)}';

    protected $description = 'Kelola peran RINOVA: lihat ringkasan, sinkron ulang, atau ubah peran satu akun.';

    public function handle(): int
    {
        if ($this->option('sync') || $this->option('reset')) {
            $sync = RinovaRoles::sync((bool) $this->option('reset'));
            if ($this->option('reset')) {
                $this->warn('Izin semua peran dikembalikan ke bawaan.');
            }
            $assigned = RinovaRoles::assignExistingUsers();
            $this->info("Sinkron: {$sync['permissions']} izin, {$sync['roles']} peran.");
            $this->info("Akun lama diberi peran: {$assigned['superadmin']} superadmin, {$assigned['member']} member.");
        }

        if ($email = $this->option('user')) {
            $user = User::query()->where('email', $email)->first();
            if (! $user) {
                $this->error("Akun dengan email {$email} tidak ditemukan.");

                return self::FAILURE;
            }

            foreach (['assign', 'remove'] as $action) {
                $role = $this->option($action);
                if (! $role) {
                    continue;
                }
                if (! array_key_exists($role, RinovaRoles::roles())) {
                    $this->error("Peran tidak dikenal: {$role}. Pilihan: " . implode(', ', array_keys(RinovaRoles::roles())));

                    return self::FAILURE;
                }
                if ($action === 'assign') {
                    $user->assignRole($role);
                    if (in_array($role, RinovaRoles::staffRoles(), true) && $user->role !== 'admin') {
                        $user->forceFill(['role' => 'admin'])->save();
                        $this->warn('Jenis akun diubah menjadi admin (staf back-office).');
                    }
                } else {
                    $user->removeRole($role);
                }
                $this->info(($action === 'assign' ? 'Ditambahkan' : 'Dicabut') . ": {$role} -> {$user->email}");
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->line("Peran {$user->email}: " . ($user->fresh()->getRoleNames()->implode(', ') ?: '-'));
        }

        $rows = [];
        foreach (RinovaRoles::roles() as $name => $def) {
            $count = User::role($name)->count();
            $model = \Spatie\Permission\Models\Role::query()->where('name', $name)->first();
            $perms = $def['permissions'] === '*' ? 'semua' : (string) ($model?->permissions()->count() ?? 0);
            $rows[] = [$name, $def['label'], $def['staff'] ? 'staf' : 'layanan', $perms, $count];
        }
        $this->table(['Peran', 'Nama', 'Jenis', 'Izin', 'Akun'], $rows);

        $noRole = User::query()->whereDoesntHave('roles')->count();
        if ($noRole > 0) {
            $this->warn("{$noRole} akun belum punya peran. Jalankan: php artisan rinova:roles --sync");
        }

        return self::SUCCESS;
    }
}