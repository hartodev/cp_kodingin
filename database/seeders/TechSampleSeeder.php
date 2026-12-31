<?php

namespace Database\Seeders;

use App\Models\TechLead;
use App\Models\User;
use App\Services\Tech\TechService;
use Illuminate\Database\Seeder;

/**
 * Contoh Rinova Tech untuk lokal / tutorial: 3 lead dan 1 penawaran terkirim.
 *   php artisan db:seed --class=TechSampleSeeder
 * Aman diulang (lead contoh dikenali dari email @contoh.test).
 */
class TechSampleSeeder extends Seeder
{
    public function run(TechService $tech): void
    {
        if (TechLead::where('email', 'like', '%@contoh.test')->exists()) {
            $this->command?->info('Contoh Rinova Tech sudah ada, dilewati.');

            return;
        }

        $admin = User::where('role', 'admin')->orderBy('id')->first();

        $rows = [
            ['Budi Santoso', 'budi@contoh.test', '081200000001', 'Toko Budi', 'web', '5_15', '1_3', 'Website toko online dengan katalog produk, keranjang, dan pembayaran transfer.'],
            ['Sari Dewi', 'sari@contoh.test', '081200000002', 'Klinik Sehat', 'web_mobile', '15_50', 'gt3', 'Aplikasi antrean pasien: pasien ambil nomor dari HP, dokter melihat daftar di web.'],
            ['Andi Wijaya', 'andi@contoh.test', '081200000003', null, 'mobile', 'lt5', 'flex', 'Aplikasi catatan keuangan pribadi sederhana untuk Android.'],
        ];

        $leads = [];
        foreach ($rows as [$name, $email, $wa, $company, $service, $budget, $timeline, $desc]) {
            $leads[] = $tech->createLead(compact('name', 'email', 'company', 'service', 'budget', 'timeline') + [
                'whatsapp' => $wa, 'description' => $desc,
            ]);
        }

        if ($admin) {
            $q = $tech->saveQuotation(new \App\Models\TechQuotation(), [
                'title'          => 'Pembuatan website toko online Toko Budi',
                'client_name'    => 'Budi Santoso',
                'client_email'   => 'budi@contoh.test',
                'client_company' => 'Toko Budi',
                'valid_until'    => now()->addDays(14)->toDateString(),
                'dp_percent'     => 50,
                'discount'       => 500000,
                'tax_percent'    => 0,
                'terms'          => TechService::DEFAULT_TERMS,
                'items'          => [
                    ['description' => 'Desain UI (5 halaman)', 'qty' => 1, 'unit' => 'paket', 'unit_price' => 2500000],
                    ['description' => 'Katalog produk + keranjang', 'qty' => 1, 'unit' => 'modul', 'unit_price' => 4000000],
                    ['description' => 'Panel admin pesanan', 'qty' => 1, 'unit' => 'modul', 'unit_price' => 3000000],
                    ['description' => 'Hosting + domain 1 tahun', 'qty' => 1, 'unit' => 'tahun', 'unit_price' => 1000000],
                ],
            ], $admin, $leads[0]);
            $tech->send($q, $admin);
        }

        $this->command?->info('Contoh Rinova Tech: 3 lead' . ($admin ? ' + 1 penawaran terkirim' : '') . '.');
    }
}