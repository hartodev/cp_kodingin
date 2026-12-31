<?php

namespace Database\Seeders;

use App\Models\DigitalProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Contoh Rinova Digital untuk lokal / tutorial.
 *   php artisan db:seed --class=DigitalSampleSeeder
 * 1 produk gratis aktif (file teks kecil) dan 1 produk berbayar (draft, tanpa file).
 */
class DigitalSampleSeeder extends Seeder
{
    public function run(): void
    {
        $path = 'digital/files/contoh-checklist-rilis-aplikasi.txt';
        Storage::disk('local')->put($path, "Checklist rilis aplikasi\n\n1. Uji login dan daftar\n2. Uji pembayaran sandbox\n3. Cek ikon dan nama aplikasi\n4. Siapkan kebijakan privasi\n");

        DigitalProduct::updateOrCreate(['slug' => 'contoh-checklist-rilis-aplikasi'], [
            'title'       => 'Checklist Rilis Aplikasi (contoh)',
            'category'    => 'ebook',
            'summary'     => 'Daftar periksa sebelum aplikasi dirilis ke Play Store.',
            'description' => "Produk contoh gratis untuk mencoba alur unduh.\nIsi: daftar periksa singkat sebelum rilis.",
            'file_path'   => $path,
            'file_name'   => 'checklist-rilis-aplikasi.txt',
            'file_size'   => (int) Storage::disk('local')->size($path),
            'version'     => '1.0',
            'price'       => 0,
            'status'      => 'active',
        ]);

        DigitalProduct::updateOrCreate(['slug' => 'contoh-template-landing-page'], [
            'title'    => 'Template Landing Page (contoh)',
            'category' => 'template',
            'summary'  => 'Template HTML landing page responsif.',
            'price'    => 49000,
            'status'   => 'draft',
        ]);

        $this->command?->info('Contoh Rinova Digital: 1 produk gratis aktif + 1 draft berbayar.');
    }
}