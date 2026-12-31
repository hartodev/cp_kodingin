<?php

namespace App\Services\Payment;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien Midtrans Core API (tanpa SDK, memakai HTTP client Laravel).
 *
 *   charge QRIS : POST /v2/charge
 *   status      : GET  /v2/{order_id}/status
 *   expire      : POST /v2/{order_id}/expire
 *
 * Kunci dibaca dari config('services.midtrans') yang berasal dari .env. Kunci tidak pernah
 * ditulis ke log, event, atau pesan galat.
 */
class MidtransClient
{
    public const SANDBOX_URL = 'https://api.sandbox.midtrans.com';
    public const PRODUCTION_URL = 'https://api.midtrans.com';

    public function configured(): bool
    {
        return $this->serverKey() !== '';
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function baseUrl(): string
    {
        return $this->isProduction() ? self::PRODUCTION_URL : self::SANDBOX_URL;
    }

    public function modeLabel(): string
    {
        return $this->isProduction() ? 'Production' : 'Sandbox';
    }

    /** Kunci cocok dengan mode? Sandbox diawali "SB-". */
    public function keyMatchesMode(): bool
    {
        $key = $this->serverKey();
        if ($key === '') {
            return false;
        }

        return $this->isProduction() ? ! str_starts_with($key, 'SB-') : str_starts_with($key, 'SB-');
    }

    /**
     * Buat tagihan QRIS. $payload sudah lengkap (transaction_details, item_details, ...).
     *
     * @return array<string,mixed>
     */
    public function chargeQris(array $payload): array
    {
        $payload['payment_type'] = 'qris';
        $payload['qris'] = array_filter([
            'acquirer' => (string) config('services.midtrans.qris_acquirer', 'gopay'),
        ]);

        $res = $this->send('post', '/v2/charge', $payload);
        $data = (array) $res->json();
        $code = (string) ($data['status_code'] ?? '');

        if (! $res->successful() || ! in_array($code, ['200', '201'], true)) {
            throw new PaymentException($this->errorMessage($data, $res->status()));
        }

        return $data;
    }

    /**
     * Status transaksi. Mengembalikan null bila transaksi tidak dikenal Midtrans (404).
     *
     * @return array<string,mixed>|null
     */
    public function status(string $orderId): ?array
    {
        $res = $this->send('get', '/v2/' . rawurlencode($orderId) . '/status');
        $data = (array) $res->json();
        $code = (string) ($data['status_code'] ?? (string) $res->status());

        if ($code === '404') {
            return null;
        }

        if (! $res->successful() || ! in_array($code, ['200', '201', '202', '407'], true)) {
            throw new PaymentException($this->errorMessage($data, $res->status()));
        }

        return $data;
    }

    /** Hentikan QR yang masih pending agar tidak bisa dibayar lagi. Galat diabaikan. */
    public function expire(string $orderId): ?array
    {
        try {
            $res = $this->send('post', '/v2/' . rawurlencode($orderId) . '/expire');

            return (array) $res->json();
        } catch (PaymentException) {
            return null;
        }
    }

    /**
     * Uji kunci tanpa membuat transaksi: minta status order acak.
     * Hasil: 'ok' (kunci diterima), 'unauthorized' (kunci salah), 'error' (jaringan / lain).
     */
    public function ping(): string
    {
        if (! $this->configured()) {
            return 'unconfigured';
        }

        try {
            $res = $this->send('get', '/v2/rinova-ping-' . bin2hex(random_bytes(4)) . '/status');
        } catch (PaymentException) {
            return 'error';
        }

        $code = (string) (((array) $res->json())['status_code'] ?? (string) $res->status());

        return match (true) {
            $code === '401' || $res->status() === 401 => 'unauthorized',
            in_array($code, ['404', '200', '201', '407'], true) => 'ok',
            default => 'error',
        };
    }

    /** signature_key = SHA512(order_id + status_code + gross_amount + server_key). */
    public function validSignature(array $notification): bool
    {
        $given = (string) ($notification['signature_key'] ?? '');
        if ($given === '' || ! $this->configured()) {
            return false;
        }

        $expected = hash('sha512',
            (string) ($notification['order_id'] ?? '')
            . (string) ($notification['status_code'] ?? '')
            . (string) ($notification['gross_amount'] ?? '')
            . $this->serverKey()
        );

        return hash_equals($expected, strtolower($given));
    }

    /** Dipakai test untuk membuat notifikasi yang sah. */
    public function sign(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey());
    }

    private function send(string $method, string $path, array $body = []): Response
    {
        if (! $this->configured()) {
            throw new PaymentException('Pembayaran QRIS belum dikonfigurasi. Hubungi admin.');
        }

        try {
            return $this->http()->{$method}($this->baseUrl() . $path, $method === 'get' ? null : $body);
        } catch (ConnectionException) {
            throw new PaymentException('Tidak bisa terhubung ke Midtrans. Coba lagi beberapa saat.');
        }
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(max(5, (int) config('services.midtrans.timeout', 20)))
            ->connectTimeout(10);
    }

    private function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key', ''));
    }

    private function errorMessage(array $data, int $http): string
    {
        $msg = (string) ($data['status_message'] ?? '');
        $code = (string) ($data['status_code'] ?? $http);

        if ($code === '401' || $http === 401) {
            return 'Kunci Midtrans ditolak (401). Periksa MIDTRANS_SERVER_KEY dan mode Sandbox/Production.';
        }

        $detail = isset($data['validation_messages']) && is_array($data['validation_messages'])
            ? ' ' . implode('; ', array_map('strval', $data['validation_messages']))
            : '';

        return trim('Midtrans menolak permintaan (' . $code . '). ' . $msg . $detail);
    }
}