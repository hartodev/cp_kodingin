<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Memastikan ada satu akun superadmin.
 * Dilewati kalau superadmin sudah ada.
 *
 * Email dan password bisa diatur lewat .env sebelum seeding:
 *   RINOVA_ADMIN_EMAIL=admin@domainmu.id
 *   RINOVA_ADMIN_PASSWORD=password-kuat
 * Kalau password kosong, dibuat acak dan ditampilkan sekali di layar.
 */
class RinovaAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::role('superadmin')->exists()) {
            $this->command?->info('Superadmin sudah ada, dilewati.');

            return;
        }

        $email = (string) (env('RINOVA_ADMIN_EMAIL') ?: 'admin@rinova.local');
        $password = (string) env('RINOVA_ADMIN_PASSWORD', '');
        $generated = $password === '';
        if ($generated) {
            $password = Str::password(16, true, true, false);
        }

        $user = User::withTrashed()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $user->name ?: 'Super Admin',
            'password' => Hash::make($password),
            'role' => 'admin',
            'email_verified_at' => now(),
            'deleted_at' => null,
        ])->save();
        $user->syncRoles(['superadmin']);

        $this->command?->info("Superadmin dibuat: {$email}");
        if ($generated) {
            $this->command?->warn("Password (catat sekarang, tidak ditampilkan lagi): {$password}");
        }
    }
}