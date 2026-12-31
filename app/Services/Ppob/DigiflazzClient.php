<?php

namespace App\Services\Ppob;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Klien API Digiflazz (buyer), tanpa SDK.
 *
 *   saldo       : POST /cek-saldo     sign = md5(username + key + "depo")
 *   daftar harga: POST /price-list    sign = md5(username + key + "pricelist")
 *   transaksi   : POST /transaction   sign = md5(username + key + ref_id)
 *                 (cek status = kirim ulang permintaan yang sama dengan ref_id yang sama)
 *   webhook     : header X-Hub-Signature = "sha1=" + HMAC-SHA1(body mentah, secret)
 *
 * Kunci dibaca dari config('services.digiflazz') (.env) dan tidak pernah dicatat.
 */
class DigiflazzClient
{
    public function configured(): bool
    {
        return $this->username() !== '' && $this->key() !== '';
    }

    public function testing(): bool
    {
        return (bool) config('services.digiflazz.testing', true);
    }

    public function modeLabel(): string
    {
        return $this->testing() ? 'Testing' : 'Live';
    }

    /** Saldo deposit Digiflazz (rupiah). */
    public function balance(): int
    {
        $data = $this->post('/cek-saldo', ['cmd' => 'deposit', 'sign' => $this->sign('depo')]);

        if (! array_key_exists('deposit', $data)) {
            throw new PpobException($this->message($data, 'Saldo tidak terbaca.'), $data['rc'] ?? null);
        }

        return (int) round((float) $data['deposit']);
    }

    /**
     * Daftar harga. $cmd: prepaid | pasca.
     *
     * @return array<int, array<string, mixed>>
     */
    public function priceList(string $cmd = 'prepaid'): array
    {
        $data = $this->post('/price-list', ['cmd' => $cmd, 'sign' => $this->sign('pricelist')]);

        // Galat dikirim sebagai objek {rc, message}; daftar dikirim sebagai array produk.
        if (! array_is_list($data)) {
            throw new PpobException($this->message($data, 'Daftar harga tidak terbaca.'), $data['rc'] ?? null);
        }

        return array_values(array_filter($data, 'is_array'));
    }

    /**
     * Transaksi prabayar atau cek status (ref_id sama).
     *
     * @return array<string, mixed> isi "data": status (Pending|Sukses|Gagal), rc, sn, message, price, ...
     */
    public function transaction(string $sku, string $customerNo, string $refId, ?int $maxPrice = null, ?string $callbackUrl = null): array
    {
        $body = array_filter([
            'buyer_sku_code' => $sku,
            'customer_no'    => $customerNo,
            'ref_id'         => $refId,
            'sign'           => $this->sign($refId),
            'max_price'      => $maxPrice,
            'cb_url'         => $callbackUrl,
        ], fn($v) => $v !== null && $v !== '');

        if ($this->testing()) {
            $body['testing'] = true;
        }

        $data = $this->post('/transaction', $body);

        if (! isset($data['status'])) {
            throw new PpobException($this->message($data, 'Respons transaksi tidak dikenal.'), $data['rc'] ?? null);
        }

        return $data;
    }

    /** Verifikasi webhook. Tanpa secret di .env, webhook selalu ditolak. */
    public function validWebhook(string $rawBody, ?string $header): bool
    {
        $secret = (string) config('services.digiflazz.webhook_secret', '');
        if ($secret === '' || ! $header) {
            return false;
        }

        $expected = 'sha1=' . hash_hmac('sha1', $rawBody, $secret);

        return hash_equals($expected, trim($header));
    }

    public function sign(string $suffix): string
    {
        return md5($this->username() . $this->key() . $suffix);
    }

    /** @return array<string|int, mixed> isi "data" */
    private function post(string $path, array $body): array
    {
        if (! $this->configured()) {
            throw new PpobException('Digiflazz belum dikonfigurasi. Hubungi admin.');
        }

        $body = ['username' => $this->username()] + $body;
        $url = rtrim((string) config('services.digiflazz.base_url', 'https://api.digiflazz.com/v1'), '/') . $path;

        try {
            $res = Http::acceptJson()->asJson()
                ->timeout(max(10, (int) config('services.digiflazz.timeout', 30)))
                ->connectTimeout(10)
                ->post($url, $body);
        } catch (ConnectionException) {
            throw new PpobException('Tidak bisa terhubung ke Digiflazz. Coba lagi beberapa saat.');
        }

        $json = $res->json();
        $data = is_array($json) && array_key_exists('data', $json) ? $json['data'] : null;

        if (! is_array($data)) {
            throw new PpobException('Digiflazz menjawab tidak normal (HTTP ' . $res->status() . ').');
        }

        return $data;
    }

    private function message(array $data, string $fallback): string
    {
        $msg = trim((string) ($data['message'] ?? ''));
        $rc = isset($data['rc']) ? ' (rc ' . $data['rc'] . ')' : '';

        return ($msg !== '' ? 'Digiflazz: ' . $msg : $fallback) . $rc;
    }

    private function username(): string
    {
        return trim((string) config('services.digiflazz.username', ''));
    }

    private function key(): string
    {
        return trim((string) config('services.digiflazz.api_key', ''));
    }
}