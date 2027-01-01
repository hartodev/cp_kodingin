<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\Payment;
use App\Models\WalletTopup;
use App\Services\Wallet\TopupService;

/** Pembayaran QRIS isi saldo (purpose "wallet_topup", W10.1). */
final class WalletTopupPaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        if ($topup = $this->topup($payment)) {
            app(TopupService::class)->markPaid($topup, $payment);
        }
    }

    public function closed(Payment $payment): void
    {
        if ($topup = $this->topup($payment)) {
            app(TopupService::class)->markClosed($topup, $payment);
        }
    }

    private function topup(Payment $payment): ?WalletTopup
    {
        if ($payment->payable_type !== (new WalletTopup())->getMorphClass() || ! $payment->payable_id) {
            return null;
        }

        return WalletTopup::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
    }
}