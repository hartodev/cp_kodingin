<?php

namespace App\Services\Ppob;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PpobProduct;
use App\Models\PpobTransaction;
use App\Models\User;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use App\Support\DocumentNumber;
use App\Support\Money;
use App\Support\Rinova;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Transaksi PPOB Rinova Pay (W5.2).
 *
 *   order()   : buat transaksi + tagihan QRIS (purpose "ppob")
 *   process() : setelah lunas, kirim ke Digiflazz (ref_id tetap, jadi aman diulang)
 *   check()   : cek status = kirim ulang permintaan dengan ref_id yang sama
 *   webhook() : kabar dari Digiflazz (X-Hub-Signature)
 * Semua perubahan status lewat apply() di dalam kunci baris.
 */
class PpobService
{
    /** Kategori yang nomornya nomor HP (62xxx diubah jadi 0xxx). */
    public const PHONE_CATEGORIES = ['Pulsa', 'Data', 'E-Money', 'Paket SMS & Telpon', 'Masa Aktif'];

    public const PAYMENT_MINUTES = 15;

    public const CHECK_INTERVAL = 30;

    public function __construct(
        private readonly DigiflazzClient $client,
        private readonly PaymentService $payments,
    ) {}

    public function client(): DigiflazzClient
    {
        return $this->client;
    }

    /** Siap menerima pesanan? Mengembalikan null bila siap, atau alasan. */
    public function unavailableReason(): ?string
    {
        return match (true) {
            ! Rinova::lineEnabled('pay')        => 'Rinova Pay belum dibuka.',
            ! $this->client->configured()       => 'Layanan PPOB sedang disiapkan. Coba lagi nanti.',
            ! $this->payments->client()->configured() => 'Pembayaran QRIS sedang disiapkan. Coba lagi nanti.',
            default                             => null,
        };
    }

    public static function normalizeCustomer(string $value, string $category = ''): string
    {
        $v = preg_replace('/[\s\-\.()]+/', '', trim($value)) ?? '';

        if (in_array($category, self::PHONE_CATEGORIES, true)) {
            if (str_starts_with($v, '+62')) {
                $v = '0' . substr($v, 3);
            } elseif (str_starts_with($v, '62') && strlen($v) >= 10) {
                $v = '0' . substr($v, 2);
            }
        }

        return $v;
    }

    public static function validCustomer(string $value): bool
    {
        return (bool) preg_match('/^[0-9A-Za-z|]{4,30}$/', $value);
    }

    /**
     * Buat transaksi + QR. Transaksi sama (user, produk, nomor) yang masih menunggu bayar dipakai lagi.
     *
     * @return array{0: PpobTransaction, 1: Payment}
     * @throws PpobException
     */
    public function order(User $user, PpobProduct $product, string $customerNo): array
    {
        if ($reason = $this->unavailableReason()) {
            throw new PpobException($reason);
        }

        if (! $product->isSellable()) {
            throw new PpobException('Produk ini sedang tidak tersedia.');
        }

        $customerNo = self::normalizeCustomer($customerNo, $product->category);
        if (! self::validCustomer($customerNo)) {
            throw new PpobException('Nomor tujuan tidak valid.');
        }

        $existing = PpobTransaction::ownedBy($user->id)
            ->where('status', PpobTransaction::PENDING_PAYMENT)
            ->where('ppob_product_id', $product->id)
            ->where('customer_no', $customerNo)
            ->latest('id')
            ->first();
        if ($existing && ($active = $this->activePayment($existing))) {
            return [$existing, $active];
        }

        $number = DocumentNumber::next('PPOB');
        $tx = PpobTransaction::create([
            'number'          => $number,
            'ref_id'          => 'RNV' . str_replace('/', '', substr($number, 5)) . Str::upper(Str::random(4)),
            'user_id'         => $user->id,
            'ppob_product_id' => $product->id,
            'buyer_sku_code'  => $product->buyer_sku_code,
            'product_name'    => $product->product_name,
            'category'        => $product->category,
            'brand'           => $product->brand,
            'customer_no'     => $customerNo,
            'base_price'      => (int) $product->base_price,
            'sell_price'      => (int) $product->sell_price,
            'status'          => PpobTransaction::PENDING_PAYMENT,
        ]);

        try {
            $payment = $this->payments->create([
                'user'           => $user,
                'line'           => 'pay',
                'purpose'        => 'ppob',
                'amount'         => (int) $product->sell_price,
                'description'    => Str::limit($product->product_name . ' ' . $customerNo, 120, ''),
                'payable'        => $tx,
                'expiry_minutes' => self::PAYMENT_MINUTES,
                'items'          => [['sku' => $product->buyer_sku_code, 'customer_no' => $customerNo]],
            ]);
        } catch (PaymentException $e) {
            $tx->forceFill(['status' => PpobTransaction::CANCELLED, 'message' => $e->getMessage()])->save();
            throw new PpobException($e->getMessage());
        }

        ActivityLog::record('ppob.order', 'Pesan ' . $product->buyer_sku_code . ' ke ' . $customerNo, $tx, ['price' => $tx->sell_price], $user);

        return [$tx, $payment];
    }

    public function activePayment(PpobTransaction $tx): ?Payment
    {
        return $tx->payments()
            ->where('status', Payment::PENDING)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    /** Pembayaran lunas -> tandai paid. Dipanggil dari handler pembayaran (di dalam transaksi). */
    public function markPaid(PpobTransaction $tx): bool
    {
        if (! in_array($tx->status, [PpobTransaction::PENDING_PAYMENT, PpobTransaction::CANCELLED], true)) {
            return false;
        }

        $tx->forceFill(['status' => PpobTransaction::PAID, 'message' => 'Pembayaran diterima, menunggu proses.'])->save();

        return true;
    }

    /** Kirim ke Digiflazz (status paid) atau cek ulang (processing). Aman dipanggil berulang. */
    public function process(int $txId): PpobTransaction
    {
        $tx = DB::transaction(function () use ($txId) {
            /** @var PpobTransaction $locked */
            $locked = PpobTransaction::query()->whereKey($txId)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PpobTransaction::PAID, PpobTransaction::PROCESSING], true)) {
                return null;
            }

            $locked->forceFill([
                'status'          => PpobTransaction::PROCESSING,
                'attempts'        => $locked->attempts + 1,
                'sent_at'         => $locked->sent_at ?? now(),
                'last_checked_at' => now(),
            ])->save();

            return $locked;
        });

        if ($tx === null) {
            return PpobTransaction::findOrFail($txId);
        }

        try {
            $data = $this->client->transaction($tx->buyer_sku_code, $tx->customer_no, $tx->ref_id, (int) $tx->sell_price);
        } catch (PpobException $e) {
            // Belum pasti diterima Digiflazz: tetap "processing", dicek ulang dengan ref_id yang sama.
            $tx->forceFill(['message' => Str::limit($e->getMessage(), 250, ''), 'rc' => $e->rc])->save();

            return $tx->fresh();
        }

        return $this->apply($tx, $data, 'api');
    }

    /** Cek status untuk polling halaman (dibatasi CHECK_INTERVAL). */
    public function poll(PpobTransaction $tx): PpobTransaction
    {
        if ($tx->status !== PpobTransaction::PROCESSING || ! $this->client->configured()) {
            return $tx;
        }

        if ($tx->last_checked_at && $tx->last_checked_at->gt(now()->subSeconds(self::CHECK_INTERVAL))) {
            return $tx;
        }

        return $this->process($tx->id);
    }

    /** Webhook Digiflazz. Hasil: ok | bad_signature | ignored. */
    public function webhook(string $rawBody, ?string $signature): string
    {
        if (! $this->client->validWebhook($rawBody, $signature)) {
            return 'bad_signature';
        }

        $data = (array) (json_decode($rawBody, true)['data'] ?? []);
        $tx = PpobTransaction::where('ref_id', (string) ($data['ref_id'] ?? ''))->first();
        if ($tx === null || ! isset($data['status'])) {
            return 'ignored';
        }

        if (! in_array($tx->status, [PpobTransaction::PROCESSING, PpobTransaction::PAID, PpobTransaction::SUCCESS, PpobTransaction::FAILED], true)) {
            return 'ignored';
        }

        $this->apply($tx, $data, 'webhook');

        return 'ok';
    }

    /** Terapkan jawaban Digiflazz {status, rc, sn, message, price}. */
    public function apply(PpobTransaction $tx, array $data, string $source): PpobTransaction
    {
        $target = match (strtolower((string) ($data['status'] ?? ''))) {
            'sukses', 'success' => PpobTransaction::SUCCESS,
            'gagal', 'failed'   => PpobTransaction::FAILED,
            default             => PpobTransaction::PROCESSING,
        };

        $result = DB::transaction(function () use ($tx, $data, $source, $target) {
            /** @var PpobTransaction $locked */
            $locked = PpobTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            $allowed = match ($from) {
                PpobTransaction::PAID, PpobTransaction::PROCESSING => true,
                PpobTransaction::SUCCESS => $target === PpobTransaction::FAILED,   // dibatalkan seller setelah sukses
                PpobTransaction::FAILED  => $target === PpobTransaction::SUCCESS && $locked->refund_status !== 'done',
                default => false,
            };

            $meta = (array) $locked->meta;
            $meta['last_' . $source] = collect($data)->only(['status', 'rc', 'message', 'sn', 'price', 'trx_id'])->all();

            $fill = [
                'provider_status' => (string) ($data['status'] ?? $locked->provider_status),
                'rc'              => isset($data['rc']) ? (string) $data['rc'] : $locked->rc,
                'message'         => Str::limit((string) ($data['message'] ?? $locked->message), 250, ''),
                'sn'              => ($data['sn'] ?? '') !== '' ? Str::limit((string) $data['sn'], 250, '') : $locked->sn,
                'provider_price'  => isset($data['price']) ? (int) round((float) $data['price']) : $locked->provider_price,
                'meta'            => $meta,
            ];

            if ($allowed && $target !== $from) {
                $fill['status'] = $target;
                if ($target === PpobTransaction::SUCCESS) {
                    $fill['completed_at'] = now();
                    $fill['refund_status'] = null;
                } elseif ($target === PpobTransaction::FAILED) {
                    $fill['completed_at'] = now();
                    $fill['refund_status'] = $locked->refund_status === 'done' ? 'done' : 'needed';
                }
            }

            $locked->forceFill($fill)->save();

            return [$locked, $allowed && $target !== $from ? $from : null];
        });

        [$fresh, $changedFrom] = $result;

        if ($changedFrom !== null && in_array($fresh->status, [PpobTransaction::SUCCESS, PpobTransaction::FAILED], true)) {
            $this->notifyUser($fresh);
            ActivityLog::record('ppob.' . $fresh->status, 'PPOB ' . $fresh->number . ': ' . $changedFrom . ' -> ' . $fresh->status, $fresh, [
                'source' => $source, 'rc' => $fresh->rc,
            ]);
        }

        return $fresh;
    }

    /** Kirim yang belum terkirim dan cek ulang yang masih diproses (dipanggil scheduler). */
    public function processPending(int $limit = 50): array
    {
        $sent = 0;
        $checked = 0;

        PpobTransaction::where('status', PpobTransaction::PAID)
            ->where('updated_at', '<', now()->subSeconds(20))
            ->orderBy('id')->limit($limit)->pluck('id')
            ->each(function ($id) use (&$sent) {
                $this->safely(fn() => $this->process((int) $id));
                $sent++;
            });

        PpobTransaction::where('status', PpobTransaction::PROCESSING)
            ->where(fn($q) => $q->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subMinutes(2)))
            ->where('created_at', '>', now()->subDays(3))
            ->orderBy('id')->limit($limit)->pluck('id')
            ->each(function ($id) use (&$checked) {
                $this->safely(fn() => $this->process((int) $id));
                $checked++;
            });

        return ['sent' => $sent, 'checked' => $checked];
    }

    /** Admin menandai dana sudah dikembalikan ke pengguna. */
    public function markRefunded(PpobTransaction $tx, User $admin, string $note): PpobTransaction
    {
        if ($tx->status !== PpobTransaction::FAILED || $tx->refund_status !== 'needed') {
            throw new PpobException('Transaksi ini tidak menunggu refund.');
        }

        $tx->forceFill([
            'refund_status' => 'done',
            'refund_note'   => Str::limit($note, 250, ''),
            'refunded_by'   => $admin->id,
            'refunded_at'   => now(),
        ])->save();

        Notification::create([
            'user_id' => $tx->user_id,
            'title'   => 'Dana Dikembalikan',
            'message' => 'Dana transaksi ' . $tx->number . ' (' . Money::format($tx->sell_price) . ') sudah dikembalikan. ' . $tx->refund_note,
            'url'     => '/dashboard/pay/transactions/' . $tx->id,
        ]);

        ActivityLog::record('ppob.refund', 'Refund PPOB ' . $tx->number, $tx, ['note' => $tx->refund_note], $admin);

        return $tx;
    }

    private function notifyUser(PpobTransaction $tx): void
    {
        if (! $tx->user_id) {
            return;
        }

        $ok = $tx->status === PpobTransaction::SUCCESS;

        try {
            Notification::create([
                'user_id' => $tx->user_id,
                'title'   => $ok ? 'Transaksi Berhasil' : 'Transaksi Gagal',
                'message' => $ok
                    ? $tx->product_name . ' ke ' . $tx->customer_no . ' berhasil.' . ($tx->sn ? ' SN: ' . $tx->sn : '')
                    : $tx->product_name . ' ke ' . $tx->customer_no . ' gagal. Dana ' . Money::format($tx->sell_price) . ' akan dikembalikan.',
                'url'     => '/dashboard/pay/transactions/' . $tx->id,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function safely(callable $fn): void
    {
        try {
            $fn();
        } catch (Throwable $e) {
            report($e);
        }
    }
}