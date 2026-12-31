<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Jobs\ProcessPpobTransaction;
use App\Models\Payment;
use App\Models\PpobTransaction;
use App\Services\Ppob\PpobService;

/**
 * Pembayaran QRIS transaksi PPOB (purpose "ppob").
 *   lunas     -> transaksi "paid", lalu dikirim ke Digiflazz setelah respons (job).
 *   expired / failed / cancelled -> transaksi yang belum dibayar jadi "cancelled".
 *   refunded  -> refund transaksi gagal tercatat "done".
 */
final class PpobPaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        $tx = $this->tx($payment);
        if ($tx && app(PpobService::class)->markPaid($tx)) {
            ProcessPpobTransaction::dispatchAfterResponse($tx->id);
        }
    }

    public function closed(Payment $payment): void
    {
        $tx = $this->tx($payment);
        if ($tx === null) {
            return;
        }

        if ($payment->status === Payment::REFUNDED) {
            if ($tx->status === PpobTransaction::FAILED && $tx->refund_status === 'needed') {
                $tx->forceFill(['refund_status' => 'done', 'refund_note' => 'Refund QRIS ' . $payment->number, 'refunded_at' => now()])->save();
            }

            return;
        }

        if ($tx->status === PpobTransaction::PENDING_PAYMENT) {
            $tx->forceFill(['status' => PpobTransaction::CANCELLED, 'message' => 'Pembayaran ' . strtolower($payment->statusLabel()) . '.'])->save();
        }
    }

    private function tx(Payment $payment): ?PpobTransaction
    {
        if ($payment->payable_type !== (new PpobTransaction())->getMorphClass() || ! $payment->payable_id) {
            return null;
        }

        return PpobTransaction::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
    }
}