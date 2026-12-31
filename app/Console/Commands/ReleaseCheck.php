<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pemeriksaan sebelum rilis / setelah deploy.
 *
 *   php artisan app:release-check
 *   php artisan app:release-check --production   (aturan ketat: APP_DEBUG mati, https, mail asli)
 *
 * Keluar dengan kode 1 bila ada FAIL, sehingga bisa dipakai di skrip deploy.
 */
class ReleaseCheck extends Command
{
    protected $signature = 'app:release-check {--production : Terapkan aturan server produksi}';

    protected $description = 'Periksa konfigurasi server, penyimpanan, rute API, dan data wajib sebelum rilis';

    /** @var array<int, array{0:string,1:string,2:string}> */
    private array $rows = [];

    private int $fails = 0;

    private int $warns = 0;

    public function handle(): int
    {
        $prod = (bool) $this->option('production') || app()->environment('production');

        $this->section('Aplikasi');
        $this->check('APP_KEY terisi', filled(config('app.key')), 'Jalankan: php artisan key:generate');
        $this->check(
            'APP_ENV',
            ! $prod || app()->environment('production'),
            'Set APP_ENV=production',
            (string) app()->environment()
        );
        $this->check('APP_DEBUG mati', ! config('app.debug') || ! $prod, 'Set APP_DEBUG=false (jangan pernah true di produksi)', config('app.debug') ? 'true' : 'false', $prod ? 'FAIL' : 'WARN');
        $url = (string) config('app.url');
        $this->check('APP_URL https', str_starts_with($url, 'https://') || ! $prod, 'Set APP_URL=https://domain-anda (dipakai untuk URL gambar & PDF)', $url, $prod ? 'FAIL' : 'WARN');
        $this->check('APP_URL bukan localhost', ! preg_match('#//(localhost|127\.0\.0\.1)#', $url) || ! $prod, 'APP_URL harus alamat publik', $url, $prod ? 'FAIL' : 'WARN');
        $this->check('Zona waktu', true, '', (string) config('app.timezone'));

        $this->section('Database');
        try {
            DB::connection()->getPdo();
            $this->check('Koneksi database', true, '', DB::connection()->getDatabaseName());
        } catch (Throwable $e) {
            $this->check('Koneksi database', false, $e->getMessage());
        }

        try {
            $pending = collect(app('migrator')->getMigrationFiles(database_path('migrations')))
                ->keys()
                ->diff(DB::table('migrations')->pluck('migration'))
                ->count();
            $this->check('Migration terpasang semua', $pending === 0, 'Jalankan: php artisan migrate --force', $pending . ' tertunda');
        } catch (Throwable $e) {
            $this->check('Migration terpasang semua', false, $e->getMessage());
        }

        $this->section('Penyimpanan');
        $link = public_path('storage');
        $this->check('storage:link', is_link($link) || is_dir($link), 'Jalankan: php artisan storage:link');
        foreach (['public', 'local'] as $disk) {
            try {
                $probe = '.release-check-' . uniqid();
                Storage::disk($disk)->put($probe, 'ok');
                Storage::disk($disk)->delete($probe);
                $this->check("Disk \"{$disk}\" bisa ditulis", true);
            } catch (Throwable $e) {
                $this->check("Disk \"{$disk}\" bisa ditulis", false, 'Periksa izin folder storage/ (chmod -R 775 storage bootstrap/cache)');
            }
        }
        $this->check('bootstrap/cache bisa ditulis', is_writable(base_path('bootstrap/cache')), 'chmod -R 775 bootstrap/cache');

        $this->section('Fitur');
        $this->check('Paket PDF (dompdf)', class_exists(\Barryvdh\DomPDF\Facade\Pdf::class), 'Jalankan: composer require barryvdh/laravel-dompdf');
        $this->check('View sertifikat PDF', view()->exists('pdf.certificate'), 'File resources/views/pdf/certificate.blade.php belum ada');
        $expiration = config('sanctum.expiration');
        $this->check('Token login kedaluwarsa', ! empty($expiration), 'Set SANCTUM_EXPIRATION (menit), misal 43200 = 30 hari', $expiration ? $expiration . ' menit' : 'tanpa batas', 'WARN');
        $mailer = (string) config('mail.default');
        $this->check('Mailer (lupa password)', ! in_array($mailer, ['log', 'array'], true) || ! $prod, 'Set MAIL_MAILER=smtp + MAIL_HOST/USERNAME/PASSWORD agar email reset terkirim', $mailer, $prod ? 'FAIL' : 'WARN');
        $this->check('MAIL_FROM_ADDRESS', filled(config('mail.from.address')) && config('mail.from.address') !== 'hello@example.com', 'Set MAIL_FROM_ADDRESS', (string) config('mail.from.address'), 'WARN');

        $this->section('Pengaturan admin');
        foreach (['site_name' => 'FAIL', 'youtube_channel_url' => 'FAIL', 'youtube_channel_name' => 'WARN', 'site_email' => 'WARN', 'site_phone' => 'WARN'] as $key => $level) {
            $value = Setting::get($key);
            $this->check("Setting {$key}", filled($value), 'Isi di Admin > Pengaturan', is_string($value) ? $value : '-', $level);
        }

        $this->section('Peran dan izin');
        $hasPermissionPackage = class_exists(\Spatie\Permission\Models\Role::class);
        $this->check('Paket spatie/laravel-permission', $hasPermissionPackage, 'Jalankan: composer install');
        if ($hasPermissionPackage) {
            try {
                $roleCount = \Spatie\Permission\Models\Role::query()->count();
                $this->check('Peran RINOVA tersedia', $roleCount >= count(\App\Support\RinovaRoles::roles()), 'Jalankan: php artisan rinova:roles --sync', $roleCount . ' peran');
                $superCount = \App\Models\User::role('superadmin')->count();
                $this->check('Ada akun superadmin', $superCount > 0, 'Jalankan: php artisan rinova:roles --sync', $superCount . ' akun');
            } catch (Throwable $e) {
                $this->check('Tabel peran dan izin', false, 'Jalankan: php artisan migrate --force');
            }
        }

        $this->section('Rute API');
        $names = collect(Route::getRoutes()->getRoutes())->map(fn($r) => $r->getName())->filter()->values();
        foreach ([
            'api.v1.auth.login', 'api.v1.catalog.courses.index', 'api.v1.learn.my-courses',
            'api.v1.shop.checkout', 'api.v1.content.notifications.index', 'api.v1.content.blog.index',
            'certificates.pdf',
        ] as $name) {
            $this->check("Rute {$name}", $names->contains($name), 'File routes/api/*.php belum lengkap, atau jalankan: php artisan route:clear');
        }

        $this->newLine();
        $this->table(['Status', 'Pemeriksaan', 'Keterangan'], $this->rows);

        $fail = $this->fails;
        $warn = $this->warns;

        $this->newLine();
        if ($fail > 0) {
            $this->error("{$fail} FAIL, {$warn} WARN. Perbaiki yang FAIL sebelum rilis.");
            return self::FAILURE;
        }

        $warn > 0 ? $this->warn("Lulus dengan {$warn} peringatan.") : $this->info('Semua pemeriksaan lulus.');
        $this->line('Ingat: cron scheduler -> * * * * * cd ' . base_path() . ' && php artisan schedule:run >> /dev/null 2>&1');

        return self::SUCCESS;
    }

    private function section(string $title): void
    {
        $this->rows[] = ['', '<options=bold>' . $title . '</>', ''];
    }

    private function check(string $label, bool $ok, string $hint = '', string $value = '', string $level = 'FAIL'): void
    {
        $status = $ok ? 'OK' : $level;

        if ($status === 'FAIL') {
            $this->fails++;
        } elseif ($status === 'WARN') {
            $this->warns++;
        }

        $color  = match ($status) {
            'OK'   => 'green',
            'WARN' => 'yellow',
            default => 'red',
        };

        $this->rows[] = [
            "<fg={$color}>{$status}</>",
            $label,
            $ok ? $value : trim($value . ($value !== '' ? ' - ' : '') . $hint),
        ];
    }
}