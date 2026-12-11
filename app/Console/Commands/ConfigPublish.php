<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\User;
use App\Services\PublicationService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Memeriksa lalu mempublikasikan konfigurasi aplikasi (tema, navigasi, layout, data source)
 * agar bisa dibaca Flutter / Web lewat /api/v1/app/{key}/{platform}/config.
 *
 *   php artisan app:config-publish kodingin              (platform mobile)
 *   php artisan app:config-publish kodingin web
 *   php artisan app:config-publish kodingin mobile --check   (hanya periksa, tidak menyimpan)
 *   php artisan app:config-publish kodingin mobile --note="Menu baru"
 *
 * Setiap kali mengubah Tema / Navigasi / Layout / Data Source di admin, jalankan lagi
 * perintah ini agar perubahan sampai ke aplikasi.
 */
class ConfigPublish extends Command
{
    protected $signature = 'app:config-publish
        {app : Key aplikasi (kolom Key di Admin > Aplikasi), misal kodingin}
        {platform=mobile : mobile atau web}
        {--note= : Catatan perubahan}
        {--check : Hanya periksa, jangan publikasikan}';

    protected $description = 'Periksa dan publikasikan konfigurasi Dynamic Platform untuk satu aplikasi dan platform';

    public function handle(PublicationService $service): int
    {
        $key      = (string) $this->argument('app');
        $platform = (string) $this->argument('platform');

        if (! in_array($platform, ['mobile', 'web'], true)) {
            $this->error('Platform harus "mobile" atau "web".');
            return self::FAILURE;
        }

        $application = Application::query()->where('key', $key)->first();

        if ($application === null) {
            $keys = Application::query()->pluck('key')->implode(', ');
            $this->error("Aplikasi dengan key \"{$key}\" tidak ditemukan. Key yang ada: " . ($keys !== '' ? $keys : '-'));
            return self::FAILURE;
        }

        $status = $application->status instanceof \BackedEnum ? $application->status->value : (string) $application->status;

        if ($status !== 'active') {
            $this->warn("Status aplikasi \"{$key}\" bukan active. Aktifkan di Admin > Aplikasi > Edit, kalau tidak API tetap menjawab 404.");
        }

        $this->info("Memeriksa konfigurasi {$key} / {$platform} ...");
        $result = $service->preview($application, $platform);

        $errors   = (array) ($result['errors'] ?? []);
        $warnings = (array) ($result['warnings'] ?? []);

        foreach ($errors as $error) {
            $this->line('<fg=red>  MASALAH :</> ' . (is_string($error) ? $error : json_encode($error)));
        }
        foreach ($warnings as $warning) {
            $this->line('<fg=yellow>  PERINGATAN :</> ' . (is_string($warning) ? $warning : json_encode($warning)));
        }

        if (! empty($result['summary']) && is_array($result['summary'])) {
            $this->line('  Ringkasan: ' . json_encode($result['summary'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }

        $active = $result['active'] ?? null;
        $this->line('  Versi aktif sekarang: ' . ($active ? 'v' . $active->version_number : 'belum pernah dipublikasikan'));

        if ($errors !== []) {
            $this->error('Belum bisa dipublikasikan. Perbaiki MASALAH di atas lewat menu admin aplikasi, lalu jalankan lagi.');
            return self::FAILURE;
        }

        if (! empty($result['identical'])) {
            $this->info('Tidak ada perubahan sejak publikasi terakhir. Konfigurasi aktif sudah terbaru.');
            return self::SUCCESS;
        }

        if ($this->option('check')) {
            $this->info('Konfigurasi valid dan siap dipublikasikan (mode --check, tidak disimpan).');
            return self::SUCCESS;
        }

        $adminId = User::query()->where('role', 'admin')->orderBy('id')->value('id');

        try {
            $publication = $service->publish(
                $application,
                $platform,
                $this->option('note') ?: 'Dipublikasikan dari artisan app:config-publish',
                $adminId ? (int) $adminId : null
            );
        } catch (DomainException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        // Pastikan API publik langsung membaca versi baru.
        Cache::forget("dp:ptr:{$key}:{$platform}");

        $this->info("Berhasil: {$key} / {$platform} dipublikasikan sebagai v{$publication->version_number}.");
        $this->line('Cek di browser: ' . url("/api/v1/app/{$key}/{$platform}/config"));

        return self::SUCCESS;
    }
}