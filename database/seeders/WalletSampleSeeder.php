<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Database\Seeder;

/**
 * Contoh Saldo untuk lokal / tutorial (W10.1).
 *   php artisan db:seed --class=WalletSampleSeeder
 * Member pertama mendapat saldo Rp 100.000 lewat "Penyesuaian admin". Aman diulang (kunci idempotensi).
 */
class WalletSampleSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('role', 'user')->orderBy('id')->first();
        if (! $user) {
            $this->command?->warn('Tidak ada member, contoh saldo dilewati.');

            return;
        }

        app(WalletService::class)->credit($user, 100000, 'adjust', 'Saldo contoh dari seeder', null, 'seed:wallet:' . $user->id);
        $this->command?->info('Saldo contoh Rp 100.000 untuk ' . $user->email);
    }
}