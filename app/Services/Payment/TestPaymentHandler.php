<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\Payment;

/** Handler untuk pembayaran uji coba dari panel admin: hanya mencatat jumlah panggilan. */
final class TestPaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        $meta = (array) $payment->meta;
        $meta['handled_paid'] = (int) ($meta['handled_paid'] ?? 0) + 1;
        $payment->forceFill(['meta' => $meta])->save();
    }

    public function closed(Payment $payment): void
    {
        $meta = (array) $payment->meta;
        $meta['handled_closed'] = (int) ($meta['handled_closed'] ?? 0) + 1;
        $payment->forceFill(['meta' => $meta])->save();
    }
}