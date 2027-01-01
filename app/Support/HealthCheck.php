<?php

namespace App\Support;

use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Models\MarketWithdrawal;
use App\Models\Payment;
use App\Models\PpobTransaction;
use App\Models\TechInvoice;
use App\Models\TechLead;
use App\Services\Payment\MidtransClient;
use App\Services\Ppob\DigiflazzClient;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Pemeriksaan kesiapan RINOVA (W9.1): konfigurasi, sistem, dan antrean yang macet.
 * Status: OK | AWAS (perlu perhatian) | GAGAL (fitur aktif tapi tidak akan jalan).
 * Tidak menghubungi layanan luar (cepat, aman dipanggil dari dashboard).
 */
final class HealthCheck
{
    public const HEARTBEAT_KEY = 'rinova.cron.heartbeat';

    /** @return array<int, array{group:string, name:string, status:string, detail:string}> */
    public static function run(): array
    {
        $rows = [];
        $add = function (string $group, string $name, string $status, string $detail = '') use (&$rows) {
            $rows[] = compact('group', 'name', 'status', 'detail');
        };
        $safeCount = fn(callable $fn) => (int) rescue($fn, 0, false);

        // ----------------------------------------------------------- konfigurasi
        $mid = app(MidtransClient::class);
        $df = app(DigiflazzClient::class);
        $line = fn(string $k) => Rinova::lineEnabled($k);
        $anyQrisLine = $line('pay') || $line('digital') || $line('market') || $line('tech');

        $add('Konfigurasi', 'Midtrans QRIS', $mid->configured() ? ($mid->keyMatchesMode() ? 'OK' : 'GAGAL') : ($anyQrisLine ? 'AWAS' : 'OK'),
            $mid->configured() ? $mid->modeLabel() . ($mid->keyMatchesMode() ? '' : ', kunci tidak cocok dengan mode') : 'kunci belum diisi');
        $add('Konfigurasi', 'Digiflazz', $df->configured() ? 'OK' : ($line('pay') ? 'GAGAL' : 'OK'),
            $df->configured() ? $df->modeLabel() : 'kunci belum diisi' . ($line('pay') ? ' padahal lini Pay aktif' : ''));
        $secret = trim((string) config('services.digiflazz.webhook_secret')) !== '';
        $add('Konfigurasi', 'Webhook Digiflazz', $secret ? 'OK' : ($line('pay') ? 'AWAS' : 'OK'), $secret ? 'secret terisi' : 'belum ada secret (status dicek tiap menit)');
        if ($line('pay') && $df->configured() && $df->testing()) {
            $add('Konfigurasi', 'Mode Digiflazz', 'AWAS', 'lini Pay aktif tapi DIGIFLAZZ_TESTING=true (transaksi tidak sungguhan)');
        }
        if ($line('pay') && ! $mid->configured()) {
            $add('Konfigurasi', 'Lini Pay', 'GAGAL', 'lini aktif tapi QRIS belum bisa dipakai');
        }
        $add('Konfigurasi', 'APP_DEBUG', app()->environment('production') && config('app.debug') ? 'GAGAL' : 'OK', config('app.debug') ? 'nyala' : 'mati');

        // ----------------------------------------------------------- sistem
        $beat = Cache::get(self::HEARTBEAT_KEY);
        $age = $beat ? now()->timestamp - (int) $beat : null;
        $add('Sistem', 'Cron scheduler', $age !== null && $age < 300 ? 'OK' : 'AWAS',
            $age === null ? 'belum ada detak (cek crontab schedule:run)' : 'detak terakhir ' . (int) floor($age / 60) . ' menit lalu');

        $upload = self::bytes((string) ini_get('upload_max_filesize'));
        $post = self::bytes((string) ini_get('post_max_size'));
        $add('Sistem', 'Batas upload PHP', $upload >= 100 * 1048576 && $post >= 100 * 1048576 ? 'OK' : 'AWAS',
            'upload_max_filesize ' . ini_get('upload_max_filesize') . ', post_max_size ' . ini_get('post_max_size') . ' (produk digital/market butuh 100M)');

        foreach (['digital', 'market'] as $dir) {
            $path = storage_path('app/' . $dir);
            $ok = (is_dir($path) || @mkdir($path, 0775, true)) && is_writable($path);
            $add('Sistem', 'Folder privat ' . $dir, $ok ? 'OK' : 'GAGAL', $path);
        }

        // ----------------------------------------------------------- antrean
        $stale = $safeCount(fn() => Payment::pending()->where('expires_at', '<', now()->subMinutes(15))->count());
        $add('Antrean', 'QRIS kedaluwarsa belum ditutup', $stale ? 'AWAS' : 'OK', $stale . ' pembayaran (seharusnya ditutup scheduler)');

        $ppobStuck = $safeCount(fn() => PpobTransaction::whereIn('status', ['paid', 'processing'])->where('updated_at', '<', now()->subMinutes(30))->count());
        $add('Antrean', 'PPOB macet > 30 menit', $ppobStuck ? 'AWAS' : 'OK', $ppobStuck . ' transaksi');
        $refund = $safeCount(fn() => PpobTransaction::where('refund_status', 'needed')->count());
        $add('Antrean', 'PPOB perlu refund', $refund ? 'AWAS' : 'OK', $refund . ' transaksi');

        $leads = $safeCount(fn() => TechLead::where('status', 'new')->where('created_at', '<', now()->subDay())->count());
        $add('Antrean', 'Konsultasi belum dihubungi > 1 hari', $leads ? 'AWAS' : 'OK', $leads . ' lead');
        $overdue = $safeCount(fn() => TechInvoice::where('status', 'unpaid')->whereDate('due_date', '<', now()->toDateString())->count());
        $add('Antrean', 'Invoice Tech lewat jatuh tempo', $overdue ? 'AWAS' : 'OK', $overdue . ' invoice');

        $sellers = $safeCount(fn() => MarketSeller::where('status', 'pending')->where('created_at', '<', now()->subDays(2))->count());
        $add('Antrean', 'Seller menunggu > 2 hari', $sellers ? 'AWAS' : 'OK', $sellers . ' seller');
        $review = $safeCount(fn() => MarketProduct::where('status', 'review')->where('updated_at', '<', now()->subDays(2))->count());
        $add('Antrean', 'Produk market menunggu review > 2 hari', $review ? 'AWAS' : 'OK', $review . ' produk');
        $wd = $safeCount(fn() => MarketWithdrawal::whereIn('status', MarketWithdrawal::OPEN)->where('created_at', '<', now()->subDays(3))->count());
        $add('Antrean', 'Penarikan seller > 3 hari', $wd ? 'AWAS' : 'OK', $wd . ' pengajuan');

        $wwd = $safeCount(fn() => \App\Models\WalletWithdrawal::whereIn('status', \App\Models\WalletWithdrawal::OPEN)->where('created_at', '<', now()->subDays(3))->count());
        $add('Antrean', 'Penarikan saldo member > 3 hari', $wwd ? 'AWAS' : 'OK', $wwd . ' pengajuan');
        $neg = $safeCount(fn() => \App\Models\Wallet::where('balance', '<', 0)->count());
        $add('Antrean', 'Saldo member minus', $neg ? 'AWAS' : 'OK', $neg . ' akun (refund QRIS isi saldo)');

        return $rows;
    }

    /** @return array{ok:int, warn:int, fail:int} */
    public static function summary(?array $rows = null): array
    {
        $rows ??= self::cached();
        $count = fn(string $s) => count(array_filter($rows, fn($r) => $r['status'] === $s));

        return ['ok' => $count('OK'), 'warn' => $count('AWAS'), 'fail' => $count('GAGAL')];
    }

    public static function cached(): array
    {
        try {
            return Cache::remember('rinova.health', 120, fn() => self::run());
        } catch (Throwable) {
            return self::run();
        }
    }

    public static function beat(): void
    {
        Cache::put(self::HEARTBEAT_KEY, now()->timestamp, 3600);
    }

    private static function bytes(string $value): int
    {
        $v = trim($value);
        if ($v === '' || $v === '-1') {
            return PHP_INT_MAX;
        }
        $n = (int) $v;

        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1073741824,
            'm' => $n * 1048576,
            'k' => $n * 1024,
            default => $n,
        };
    }
}