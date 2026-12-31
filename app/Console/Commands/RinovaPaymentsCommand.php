<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;

/**
 * php artisan rinova:payments            ringkasan + kesiapan Midtrans (baca-saja, tanpa menghubungi Midtrans)
 * php artisan rinova:payments --ping     uji kunci ke Midtrans (tanpa membuat transaksi)
 * php artisan rinova:payments --expire   tutup pembayaran pending yang lewat batas waktu (cek ke Midtrans dulu)
 *
 * Kunci tidak pernah dicetak.
 */
class RinovaPaymentsCommand extends Command
{
    protected $signature = 'rinova:payments {--ping : Uji kunci Midtrans} {--expire : Tutup pembayaran pending yang kedaluwarsa}';

    protected $description = 'Status modul pembayaran RINOVA (Midtrans QRIS)';

    public function handle(PaymentService $payments): int
    {
        $mid = $payments->client();

        $this->line('Midtrans mode     : ' . $mid->modeLabel() . ' (' . $mid->baseUrl() . ')');
        $this->line('Server key        : ' . ($mid->configured() ? 'terisi' : 'KOSONG'));
        $this->line('Client key        : ' . (trim((string) config('services.midtrans.client_key')) !== '' ? 'terisi' : 'kosong (belum wajib)'));
        $this->line('Kunci cocok mode  : ' . ($mid->configured() ? ($mid->keyMatchesMode() ? 'ya' : 'TIDAK') : '-'));
        $this->line('Batas QR (menit)  : ' . (int) config('services.midtrans.expiry_minutes', 30));
        $this->line('Notification URL  : ' . route('api.v1.payments.midtrans.notify'));

        $counts = Payment::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $this->line('Pembayaran        : ' . ($counts->isEmpty() ? '0' : $counts->map(fn($n, $s) => "$s=$n")->implode(', ')));

        $code = self::SUCCESS;

        if ($this->option('ping')) {
            $result = $mid->ping();
            $label = [
                'ok'           => 'OK, kunci diterima Midtrans',
                'unauthorized' => 'DITOLAK (401): kunci salah atau mode Sandbox/Production tertukar',
                'unconfigured' => 'kunci belum diisi',
                'error'        => 'tidak bisa terhubung ke Midtrans',
            ][$result] ?? $result;
            $this->line('Uji kunci         : ' . $label);
            if ($result !== 'ok') {
                $code = self::FAILURE;
            }
        }

        if ($this->option('expire')) {
            $n = $payments->expireStale();
            $this->line("Ditutup           : $n pembayaran");
        }

        return $code;
    }
}