<?php

namespace App\Console\Commands;

use App\Support\HealthCheck;
use Illuminate\Console\Command;

/** php artisan rinova:health  -> tabel kesiapan semua lini. Exit 1 bila ada GAGAL. Kunci tidak pernah dicetak. */
class RinovaHealthCommand extends Command
{
    protected $signature = 'rinova:health';

    protected $description = 'Pemeriksaan kesiapan RINOVA (konfigurasi, sistem, antrean)';

    public function handle(): int
    {
        $rows = HealthCheck::run();
        $this->table(['Status', 'Kelompok', 'Pemeriksaan', 'Keterangan'], array_map(fn($r) => [$r['status'], $r['group'], $r['name'], $r['detail']], $rows));

        $s = HealthCheck::summary($rows);
        $this->line("OK {$s['ok']}  AWAS {$s['warn']}  GAGAL {$s['fail']}");

        return $s['fail'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}