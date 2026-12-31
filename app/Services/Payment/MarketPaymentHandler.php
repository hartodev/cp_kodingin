<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\MarketOrder;
use App\Models\Payment;
use App\Services\Market\MarketService;

/** Pembayaran QRIS Rinova Market (purpose "market"). */
final class MarketPaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        if ($order = $this->order($payment)) {
            app(MarketService::class)->markPaid($order);
        }
    }

    public function closed(Payment $payment): void
    {
        $order = $this->order($payment);
        if ($order === null) {
            return;
        }

        if ($payment->status === Payment::REFUNDED) {
            app(MarketService::class)->markRefunded($order);
        } elseif ($order->status === 'pending') {
            $order->forceFill(['status' => 'cancelled'])->save();
        }
    }

    private function order(Payment $payment): ?MarketOrder
    {
        if ($payment->payable_type !== (new MarketOrder())->getMorphClass() || ! $payment->payable_id) {
            return null;
        }

        return MarketOrder::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
    }
}