<?php

namespace App\Console\Commands;

use App\Support\Rinova;
use Illuminate\Console\Command;

class RinovaStatus extends Command
{
    protected $signature = 'rinova:status
        {--enable=* : Aktifkan lini, contoh --enable=pay}
        {--disable=* : Nonaktifkan lini, contoh --disable=pay}';

    protected $description = 'Tampilkan brand, zona waktu, bahasa, dan status lini RINOVA (bisa menyalakan atau mematikan lini).';

    public function handle(): int
    {
        foreach (['enable' => true, 'disable' => false] as $option => $state) {
            foreach ((array) $this->option($option) as $key) {
                if (! Rinova::lineExists((string) $key)) {
                    $this->error("Lini tidak dikenal: {$key}. Pilihan: " . implode(', ', array_keys(Rinova::lines())));

                    return self::FAILURE;
                }

                Rinova::setLineEnabled((string) $key, $state);
                $this->info(($state ? 'Diaktifkan' : 'Dinonaktifkan') . ": {$key}");
            }
        }

        $this->line('Brand        : ' . Rinova::brand('name'));
        $this->line('Tagline      : ' . Rinova::brand('tagline', '-'));
        $this->line('Bahasa       : ' . app()->getLocale());
        $this->line('Waktu server : ' . now()->format('Y-m-d H:i:s') . ' (' . config('app.timezone') . ')');
        $this->line('Waktu tampil : ' . Rinova::wib(now(), 'd M Y H:i:s') . ' (' . Rinova::timezone() . ')');
        $this->newLine();

        $rows = array_map(fn (array $l) => [
            $l['key'],
            $l['name'],
            $l['enabled'] ? 'AKTIF' : 'nonaktif',
            $l['path'],
        ], array_values(Rinova::lines()));

        $this->table(['Key', 'Nama', 'Status', 'Path'], $rows);

        return self::SUCCESS;
    }
}