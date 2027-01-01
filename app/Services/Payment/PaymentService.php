<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Rinova;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Modul pembayaran pusat RINOVA.
 *
 *   $payment = app(PaymentService::class)->create([
 *       'user' => $user, 'line' => 'academy', 'purpose' => 'course_order',
 *       'amount' => 50000, 'description' => 'Order INV-...', 'payable' => $order,
 *   ]);
 *
 * Status hanya berubah lewat apply() (notifikasi Midtrans, cek status, kedaluwarsa),
 * di dalam transaksi + kunci baris, sehingga aman dipanggil berkali-kali (idempoten).
 * Saat lunas / berakhir, handler milik purpose dipanggil (lihat HANDLERS).
 */
class PaymentService
{
    public const MIN_AMOUNT = 1000;
    public const MAX_AMOUNT = 10000000; // batas QRIS per transaksi

    /** purpose => kelas PaymentHandler. */
    public const HANDLERS = [
        'test'         => TestPaymentHandler::class,
        'course_order' => CoursePaymentHandler::class,
        'ppob'         => PpobPaymentHandler::class,
        'tech_invoice' => TechInvoicePaymentHandler::class,
        'digital'      => DigitalPaymentHandler::class,
        'market'       => MarketPaymentHandler::class,
        'wallet_topup' => WalletTopupPaymentHandler::class,
    ];

    public const LINES = ['academy', 'pay', 'tech', 'digital', 'market'];

    /** Jeda minimum antar cek status ke Midtrans untuk satu pembayaran (detik). */
    public const CHECK_INTERVAL = 10;

    public function __construct(private readonly MidtransClient $midtrans) {}

    public function client(): MidtransClient
    {
        return $this->midtrans;
    }

    /**
     * Buat tagihan QRIS. Galat Midtrans -> pembayaran dicatat "failed" lalu PaymentException.
     *
     * @param array{user:User|null, line?:string, purpose:string, amount:int, description?:string,
     *              payable?:Model|null, items?:array, meta?:array, expiry_minutes?:int} $data
     */
    public function create(array $data): Payment
    {
        if (! $this->midtrans->configured()) {
            throw new PaymentException('Pembayaran QRIS belum dikonfigurasi. Hubungi admin.');
        }

        $amount = (int) ($data['amount'] ?? 0);
        if ($amount < self::MIN_AMOUNT || $amount > self::MAX_AMOUNT) {
            throw new PaymentException('Nominal QRIS harus antara Rp ' . number_format(self::MIN_AMOUNT, 0, ',', '.')
                . ' dan Rp ' . number_format(self::MAX_AMOUNT, 0, ',', '.') . '.');
        }

        $line = (string) ($data['line'] ?? 'academy');
        if (! in_array($line, self::LINES, true)) {
            throw new PaymentException('Lini pembayaran tidak dikenal: ' . $line);
        }

        $purpose = (string) ($data['purpose'] ?? '');
        if (! preg_match('/^[a-z][a-z0-9_]{1,39}$/', $purpose)) {
            throw new PaymentException('Jenis pembayaran tidak valid.');
        }

        /** @var User|null $user */
        $user = $data['user'] ?? null;
        $payable = $data['payable'] ?? null;
        $minutes = (int) ($data['expiry_minutes'] ?? config('services.midtrans.expiry_minutes', 30));
        $minutes = max(5, min(1440, $minutes));
        $description = Str::limit((string) ($data['description'] ?? Payment::PURPOSE_LABELS[$purpose] ?? $purpose), 250, '');

        $number = DocumentNumber::next('PAY');
        $orderId = str_replace('/', '-', $number) . '-' . Str::upper(Str::random(4));

        $payment = Payment::create([
            'number'            => $number,
            'user_id'           => $user?->id,
            'line'              => $line,
            'purpose'           => $purpose,
            'payable_type'      => $payable?->getMorphClass(),
            'payable_id'        => $payable?->getKey(),
            'description'       => $description,
            'amount'            => $amount,
            'fee'               => 0,
            'method'            => 'qris',
            'provider'          => 'midtrans',
            'provider_order_id' => $orderId,
            'status'            => Payment::PENDING,
            'expires_at'        => now()->addMinutes($minutes),
            'meta'              => array_filter([
                'items' => $data['items'] ?? null,
                'mode'  => $this->midtrans->modeLabel(),
            ] + (array) ($data['meta'] ?? [])),
        ]);

        $start = now()->setTimezone(Rinova::timezone());
        $payload = [
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $payment->total()],
            'item_details'        => [[
                'id'       => Str::limit($purpose, 50, ''),
                'price'    => $payment->total(),
                'quantity' => 1,
                'name'     => Str::limit($description, 50, ''),
            ]],
            'custom_expiry'       => [
                'order_time'      => $start->format('Y-m-d H:i:s O'),
                'expiry_duration' => $minutes,
                'unit'            => 'minute',
            ],
        ];
        if ($user) {
            $payload['customer_details'] = array_filter([
                'first_name' => Str::limit((string) $user->name, 50, ''),
                'email'      => $user->email,
            ]);
        }

        try {
            $res = $this->midtrans->chargeQris($payload);
        } catch (PaymentException $e) {
            $payment->forceFill(['status' => Payment::FAILED])->save();
            $this->event($payment, 'charge_failed', null, ['message' => $e->getMessage()]);
            ActivityLog::record('payment.charge_failed', 'QRIS gagal dibuat ' . $payment->number, $payment, ['message' => $e->getMessage()], $user);

            throw $e;
        }

        $qrUrl = collect((array) ($res['actions'] ?? []))
            ->first(fn($a) => in_array($a['name'] ?? '', ['generate-qr-code', 'generate-qr-code-v2'], true))['url'] ?? null;

        $payment->forceFill([
            'provider_ref' => $res['transaction_id'] ?? null,
            'qr_string'    => $res['qr_string'] ?? null,
            'qr_url'       => $qrUrl,
            'expires_at'   => $this->parseWib($res['expiry_time'] ?? null) ?? $payment->expires_at,
        ])->save();

        $this->event($payment, 'created', $res['transaction_status'] ?? 'pending', $this->clean($res));
        ActivityLog::record('payment.created', 'Tagihan QRIS ' . $payment->number, $payment, [
            'purpose' => $purpose, 'amount' => $amount,
        ], $user);

        return $payment->fresh();
    }

    /**
     * Notifikasi HTTP dari Midtrans. Hasil: 'ok', 'ignored', 'bad_signature', 'mismatch'.
     * Bila verify_status aktif, status diambil ulang dari API Midtrans (bukan dipercaya dari body).
     */
    public function handleNotification(array $body, ?string $ip = null): string
    {
        if (! $this->midtrans->validSignature($body)) {
            return 'bad_signature';
        }

        $payment = Payment::where('provider_order_id', (string) ($body['order_id'] ?? ''))->first();
        if ($payment === null) {
            return 'ignored'; // misalnya notifikasi uji dari dashboard Midtrans
        }

        $data = $body;
        if (config('services.midtrans.verify_status', true)) {
            $fresh = $this->midtrans->status($payment->provider_order_id);
            if ($fresh === null) {
                $this->event($payment, 'notify_rejected', $payment->status, ['reason' => 'tidak ada di API status'] + $this->clean($body), $ip);

                return 'ignored';
            }
            $data = $fresh;
        }

        return $this->apply($payment, $data, 'notify', $ip);
    }

    /** Ambil status terbaru dari Midtrans. $force = abaikan jeda CHECK_INTERVAL. */
    public function refresh(Payment $payment, bool $force = false): Payment
    {
        if (! $force && $payment->last_checked_at && $payment->last_checked_at->gt(now()->subSeconds(self::CHECK_INTERVAL))) {
            return $payment;
        }

        $payment->forceFill(['last_checked_at' => now()])->saveQuietly();

        $data = $this->midtrans->status($payment->provider_order_id);
        if ($data !== null) {
            $this->apply($payment, $data, 'check');
        }

        $payment = $payment->fresh();

        // Lewat batas waktu + 2 menit dan Midtrans masih pending / tidak kenal: tutup di sisi kita.
        if ($payment->isPending() && $payment->expires_at && $payment->expires_at->lt(now()->subMinutes(2))) {
            $this->midtrans->expire($payment->provider_order_id);
            $this->transition($payment->id, Payment::EXPIRED, 'expired_local', null, ['reason' => 'lewat batas waktu']);
            $payment = $payment->fresh();
        }

        return $payment;
    }

    /** Cek status untuk halaman polling: hanya bila masih pending dan sudah waktunya. */
    public function poll(Payment $payment): Payment
    {
        if (! $payment->isPending() || ! $this->midtrans->configured()) {
            return $payment;
        }

        try {
            return $this->refresh($payment);
        } catch (PaymentException) {
            return $payment->fresh();
        }
    }

    /** Batalkan pembayaran pending (QR ditutup di Midtrans bila bisa). Pembayaran yang sudah lunas tidak berubah. */
    public function cancel(Payment $payment, string $reason = 'dibatalkan'): Payment
    {
        if (! $payment->isPending()) {
            return $payment;
        }

        if ($this->midtrans->configured()) {
            $this->midtrans->expire($payment->provider_order_id);

            try {
                $data = $this->midtrans->status($payment->provider_order_id);
                if ($data !== null && $this->mapStatus((string) ($data['transaction_status'] ?? '')) === Payment::PAID) {
                    $this->apply($payment, $data, 'check');

                    return $payment->fresh();
                }
            } catch (PaymentException) {
                // lanjut tutup di sisi kita
            }
        }

        $this->transition($payment->id, Payment::CANCELLED, 'cancel', null, ['reason' => $reason]);

        return $payment->fresh();
    }

    /** Tutup semua pembayaran pending yang sudah lewat batas waktu. Mengembalikan jumlah yang berubah. */
    public function expireStale(int $limit = 200): int
    {
        $changed = 0;

        Payment::pending()
            ->where('expires_at', '<', now()->subMinutes(2))
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->each(function (Payment $payment) use (&$changed) {
                try {
                    $after = $this->refresh($payment, true);
                } catch (PaymentException) {
                    $after = $payment;
                }
                if (! $after->isPending()) {
                    $changed++;
                }
            });

        return $changed;
    }

    /**
     * Terapkan data status Midtrans (notifikasi atau API status) ke pembayaran.
     * Hasil: 'ok' atau 'mismatch' (nominal tidak cocok, status tidak diubah).
     */
    public function apply(Payment $payment, array $data, string $source, ?string $ip = null): string
    {
        $providerStatus = (string) ($data['transaction_status'] ?? '');
        $target = $this->mapStatus($providerStatus, (string) ($data['fraud_status'] ?? ''));
        $clean = $this->clean($data);

        $gross = isset($data['gross_amount']) ? (int) round((float) $data['gross_amount']) : null;
        if ($target === Payment::PAID && $gross !== null && $gross !== $payment->total()) {
            $this->event($payment, 'amount_mismatch', $payment->status, $clean + ['expected' => $payment->total()], $ip, $providerStatus);
            ActivityLog::record('payment.amount_mismatch', 'Nominal Midtrans tidak cocok ' . $payment->number, $payment, [
                'expected' => $payment->total(), 'received' => $gross,
            ]);

            return 'mismatch';
        }

        $this->transition($payment->id, $target, $source, $providerStatus, $clean, $ip, $data['transaction_id'] ?? null,
            $this->parseWib($data['settlement_time'] ?? null));

        return 'ok';
    }

    /** settlement/capture -> paid, pending -> pending, expire -> expired, dst. */
    public function mapStatus(string $status, string $fraud = ''): ?string
    {
        return match ($status) {
            'settlement' => Payment::PAID,
            'capture'    => $fraud === 'challenge' ? null : Payment::PAID,
            'pending'    => Payment::PENDING,
            'expire'     => Payment::EXPIRED,
            'cancel'     => Payment::CANCELLED,
            'deny', 'failure' => Payment::FAILED,
            'refund', 'partial_refund' => Payment::REFUNDED,
            default      => null,
        };
    }

    /** Boleh pindah dari status $from ke $to? */
    public static function allowed(string $from, ?string $to): bool
    {
        if ($to === null || $from === $to) {
            return false;
        }

        return match ($from) {
            Payment::PENDING => true,
            // Uang sudah masuk walau di sisi kita sempat ditutup: tetap diakui lunas.
            Payment::EXPIRED, Payment::FAILED, Payment::CANCELLED => $to === Payment::PAID,
            Payment::PAID => $to === Payment::REFUNDED,
            default => false,
        };
    }

    private function transition(int $paymentId, ?string $target, string $source, ?string $providerStatus, array $data,
        ?string $ip = null, ?string $ref = null, ?Carbon $paidAt = null): void
    {
        DB::transaction(function () use ($paymentId, $target, $source, $providerStatus, $data, $ip, $ref, $paidAt) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($paymentId)->lockForUpdate()->firstOrFail();
            $from = (string) $locked->status;
            $move = self::allowed($from, $target);

            if ($move) {
                $locked->forceFill(array_filter([
                    'status'       => $target,
                    'paid_at'      => $target === Payment::PAID ? ($paidAt ?? now()) : null,
                    'provider_ref' => $ref ?: null,
                ], fn($v) => $v !== null))->save();
            }

            // Notifikasi yang sama berulang tidak menambah riwayat; cek status tanpa perubahan juga tidak.
            if ($move || $source === 'notify' && ! $this->lastEventSame($locked, $providerStatus)) {
                $this->event($locked, $source, $locked->status, $data + ($move ? ['from' => $from] : []), $ip, $providerStatus);
            }

            if (! $move) {
                return;
            }

            $handler = $this->handler($locked->purpose);
            if ($handler) {
                $target === Payment::PAID ? $handler->paid($locked) : $handler->closed($locked);
            }

            ActivityLog::record('payment.' . $target, 'Pembayaran ' . $locked->number . ': ' . $from . ' -> ' . $target, $locked, [
                'source' => $source, 'amount' => $locked->total(),
            ]);
        });
    }

    private function lastEventSame(Payment $payment, ?string $providerStatus): bool
    {
        return PaymentEvent::where('payment_id', $payment->id)
            ->where('type', 'notify')
            ->latest('id')
            ->value('provider_status') === $providerStatus;
    }

    public function handler(string $purpose): ?PaymentHandler
    {
        $class = self::HANDLERS[$purpose] ?? null;

        return $class ? app($class) : null;
    }

    private function event(Payment $payment, string $type, ?string $status, array $data = [], ?string $ip = null, ?string $providerStatus = null): void
    {
        try {
            PaymentEvent::create([
                'payment_id'      => $payment->id,
                'type'            => $type,
                'status'          => $status ?? $payment->status,
                'provider_status' => $providerStatus ?? ($data['transaction_status'] ?? null),
                'ip'              => $ip,
                'data'            => $data === [] ? null : $data,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Buang data yang tidak perlu / sensitif dari respons Midtrans sebelum disimpan. */
    private function clean(array $data): array
    {
        unset($data['signature_key'], $data['qr_string'], $data['actions'], $data['customer_details']);

        return collect($data)
            ->only(['status_code', 'status_message', 'transaction_id', 'order_id', 'gross_amount', 'currency',
                'payment_type', 'transaction_time', 'transaction_status', 'fraud_status', 'settlement_time',
                'expiry_time', 'acquirer', 'issuer', 'merchant_id', 'reason', 'message', 'expected'])
            ->map(fn($v) => is_scalar($v) || $v === null ? $v : json_encode($v))
            ->all();
    }

    /** Waktu dari Midtrans (format "Y-m-d H:i:s", zona WIB) -> Carbon UTC. */
    private function parseWib(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value, 'Asia/Jakarta')->utc();
        } catch (Throwable) {
            return null;
        }
    }
}