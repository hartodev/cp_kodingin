<?php

namespace App\Services\Wallet;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTopup;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use App\Support\DocumentNumber;
use App\Support\Money;
use App\Support\Rinova;

/**
 * Isi saldo lewat QRIS (W10.1). Saldo baru bertambah setelah Midtrans menyatakan lunas
 * (WalletTopupPaymentHandler), dengan kunci idempotensi "topup:{id}".
 */
class TopupService
{
    public const PAYMENT_MINUTES = 30;

    public function __construct(
        private readonly PaymentService $payments,
        private readonly WalletService $wallets,
    ) {}

    /** @return array{0: WalletTopup, 1: Payment} */
    public function start(User $user, int $amount): array
    {
        if (! Rinova::lineEnabled('pay')) {
            throw new WalletException('Isi saldo sedang tidak tersedia.');
        }
        if ($amount < WalletService::topupMin() || $amount > WalletService::topupMax()) {
            throw new WalletException('Nominal isi saldo antara ' . Money::format(WalletService::topupMin()) . ' dan ' . Money::format(WalletService::topupMax()) . '.');
        }
        if ($this->wallets->wallet($user)->isFrozen()) {
            throw new WalletException('Saldo sedang dibekukan. Hubungi admin.');
        }

        // Tagihan yang sama masih aktif: pakai lagi, jangan buat QR baru.
        $existing = WalletTopup::ownedBy($user->id)->where('status', 'pending')->where('amount', $amount)->latest('id')->first();
        if ($existing && ($payment = $existing->payments()->where('status', Payment::PENDING)->where('expires_at', '>', now())->latest('id')->first())) {
            return [$existing, $payment];
        }

        $topup = WalletTopup::create([
            'number'  => DocumentNumber::next('TOP'),
            'user_id' => $user->id,
            'amount'  => $amount,
            'status'  => 'pending',
        ]);

        try {
            $payment = $this->payments->create([
                'user'           => $user,
                'line'           => 'pay',
                'purpose'        => 'wallet_topup',
                'amount'         => $amount,
                'description'    => 'Isi saldo ' . $topup->number,
                'payable'        => $topup,
                'expiry_minutes' => self::PAYMENT_MINUTES,
            ]);
        } catch (PaymentException $e) {
            $topup->forceFill(['status' => 'failed'])->save();
            throw new WalletException($e->getMessage());
        }

        ActivityLog::record('wallet.topup.start', 'Isi saldo ' . $topup->number, $topup, ['amount' => $amount], $user);

        return [$topup, $payment];
    }

    /** Dipanggil handler saat QRIS lunas (di dalam transaksi + kunci). */
    public function markPaid(WalletTopup $topup, Payment $payment): void
    {
        if ($topup->status === 'paid' || $topup->status === 'refunded') {
            return;
        }

        $topup->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $this->wallets->credit($topup->user_id, (int) $topup->amount, 'topup', 'Isi saldo ' . $topup->number, $topup, 'topup:' . $topup->id);

        Notification::create([
            'user_id' => $topup->user_id,
            'title'   => 'Saldo Bertambah',
            'message' => 'Isi saldo ' . Money::format($topup->amount) . ' berhasil (' . $topup->number . ').',
            'url'     => '/dashboard/saldo',
        ]);
    }

    public function markClosed(WalletTopup $topup, Payment $payment): void
    {
        if ($payment->status === Payment::REFUNDED) {
            if ($topup->status === 'paid') {
                $topup->forceFill(['status' => 'refunded'])->save();
                // Saldo boleh minus: dana QRIS sudah kembali ke pembeli.
                $this->wallets->debit($topup->user_id, (int) $topup->amount, 'topup_refund', 'Refund isi saldo ' . $topup->number, $topup, 'topup-refund:' . $topup->id, null, true);
            }

            return;
        }

        if ($topup->status === 'pending') {
            $topup->forceFill(['status' => in_array($payment->status, ['expired', 'failed', 'cancelled'], true) ? $payment->status : 'cancelled'])->save();
        }
    }
}