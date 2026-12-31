<?php

namespace Database\Seeders;

use App\Support\DynamicPlatformData;
use Illuminate\Database\Seeder;

/**
 * Mengisi Dynamic Platform dari database/seeders/data/dynamic_platform.json
 * (aplikasi "kodingin", tema, template, layout, navigasi, katalog komponen).
 * Dilewati kalau database sudah punya data aplikasi.
 * Perbarui file JSON dari database lokal: php artisan rinova:dp-export
 */
class DynamicPlatformSeeder extends Seeder
{
    public function run(): void
    {
        $result = DynamicPlatformData::import();

        if (! empty($result['skipped'])) {
            $this->command?->info('Dynamic Platform sudah berisi, dilewati.');

            return;
        }

        if (! empty($result['missing'])) {
            $this->command?->warn('File dynamic_platform.json tidak ada. Memakai seeder komponen dan template sistem.');
            $this->call([ComponentDefinitionSeeder::class, SystemTemplateSeeder::class]);

            return;
        }

        $this->command?->info('Dynamic Platform diisi: ' . array_sum($result) . ' baris.');
    }
}