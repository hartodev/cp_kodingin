<?php

namespace App\Console\Commands;

use App\Support\DynamicPlatformData;
use Illuminate\Console\Command;

class RinovaDpExport extends Command
{
    protected $signature = 'rinova:dp-export {--path= : Lokasi file (bawaan database/seeders/data/dynamic_platform.json)}';

    protected $description = 'Ekspor data Dynamic Platform dari database ke file JSON untuk seeder.';

    public function handle(): int
    {
        $path = $this->option('path') ?: null;
        $counts = DynamicPlatformData::export($path);

        $this->table(['Tabel', 'Baris'], collect($counts)->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->info('Tersimpan: ' . DynamicPlatformData::path($path));

        return self::SUCCESS;
    }
}