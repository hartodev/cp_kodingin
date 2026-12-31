<?php

namespace Database\Seeders;

use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Contoh Rinova Market untuk lokal / tutorial.
 *   php artisan db:seed --class=MarketSampleSeeder
 * Memakai member pertama sebagai seller contoh (toko aktif) + 1 produk tayang.
 */
class MarketSampleSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('role', 'user')->orderBy('id')->first();
        if (! $user) {
            $this->command?->warn('Tidak ada member, contoh Market dilewati.');

            return;
        }

        $seller = MarketSeller::updateOrCreate(['user_id' => $user->id], [
            'store_name'        => 'Toko Contoh',
            'slug'              => 'toko-contoh',
            'description'       => 'Seller contoh untuk tutorial.',
            'phone'             => '081200000000',
            'bank_name'         => 'BCA',
            'bank_account_no'   => '1234567890',
            'bank_account_name' => $user->name,
            'status'            => 'approved',
            'approved_at'       => now(),
        ]);
        rescue(fn() => $user->assignRole('seller'), null, false);

        $path = 'market/files/contoh-aplikasi-kasir.txt';
        Storage::disk('local')->put($path, "Contoh paket aplikasi kasir (bukan aplikasi sungguhan).\n");

        MarketProduct::updateOrCreate(['slug' => 'contoh-aplikasi-kasir'], [
            'market_seller_id' => $seller->id,
            'title'            => 'Aplikasi Kasir Sederhana (contoh)',
            'category'         => 'web_app',
            'summary'          => 'Kasir berbasis web untuk toko kecil.',
            'description'      => "Produk contoh untuk mencoba alur Market.\nFitur: transaksi, stok, laporan harian.",
            'file_path'        => $path,
            'file_name'        => 'aplikasi-kasir.txt',
            'file_size'        => (int) Storage::disk('local')->size($path),
            'version'          => '1.0',
            'price'            => 150000,
            'status'           => 'approved',
            'reviewed_at'      => now(),
        ]);

        $this->command?->info('Contoh Rinova Market: Toko Contoh + 1 produk tayang.');
    }
}