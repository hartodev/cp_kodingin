<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\DigitalOrder;
use App\Models\Payment;
use App\Services\Digital\DigitalService;

/** Pembayaran QRIS produk digital (purpose "digital"). */
final class DigitalPaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        if ($order = $this->order($payment)) {
            app(DigitalService::class)->markPaid($order);
        }
    }

    public function closed(Payment $payment): void
    {
        $order = $this->order($payment);
        if ($order === null) {
            return;
        }

        if ($payment->status === Payment::REFUNDED && $order->status === 'paid') {
            $order->forceFill(['status' => 'refunded'])->save();
        } elseif ($order->status === 'pending') {
            $order->forceFill(['status' => 'cancelled'])->save();
        }
    }

    private function order(Payment $payment): ?DigitalOrder
    {
        if ($payment->payable_type !== (new DigitalOrder())->getMorphClass() || ! $payment->payable_id) {
            return null;
        }

        return DigitalOrder::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
    }
}