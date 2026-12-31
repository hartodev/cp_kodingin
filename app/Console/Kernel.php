<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Hapus token Sanctum yang sudah kedaluwarsa lebih dari 24 jam.
        $schedule->command('sanctum:prune-expired --hours=24')->daily();

        // Hapus catatan aktivitas admin yang lebih tua dari 365 hari.
        $schedule->command('rinova:audit --prune=365')->dailyAt('02:30');

        // Tutup QRIS yang lewat batas waktu (cek ke Midtrans dulu). W4.2
        $schedule->command('rinova:payments --expire')->everyFiveMinutes()->withoutOverlapping();

        // Sinkron daftar harga Digiflazz tiap hari 03:10 WIB (20:10 UTC). W5.1
        $schedule->command('rinova:ppob --sync --force')->dailyAt('20:10')->withoutOverlapping();

        // Kirim transaksi PPOB yang sudah dibayar dan cek yang masih diproses. W5.2
        $schedule->command('rinova:ppob --process')->everyMinute()->withoutOverlapping();

        // Detak scheduler untuk pemeriksaan kesehatan (W9.1).
        $schedule->call(fn () => \App\Support\HealthCheck::beat())->everyMinute()->name('rinova-heartbeat');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}