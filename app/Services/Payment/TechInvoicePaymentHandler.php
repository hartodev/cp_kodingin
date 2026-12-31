<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\Payment;
use App\Models\TechInvoice;
use App\Services\Tech\ProjectService;

/**
 * Pembayaran QRIS invoice Rinova Tech (purpose "tech_invoice").
 *   lunas    -> invoice lunas (DP lunas -> proyek mulai dikerjakan)
 *   refunded -> invoice "Dikembalikan"
 *   expired / failed / cancelled -> invoice tetap belum dibayar (bisa bayar ulang)
 */
final class TechInvoicePaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        if ($invoice = $this->invoice($payment)) {
            app(ProjectService::class)->markInvoicePaid($invoice, 'qris', null, 'QRIS ' . $payment->number);
        }
    }

    public function closed(Payment $payment): void
    {
        if ($payment->status !== Payment::REFUNDED) {
            return;
        }

        $invoice = $this->invoice($payment);
        if ($invoice && $invoice->status === 'paid' && $invoice->paid_via === 'qris') {
            $invoice->forceFill(['status' => 'refunded'])->save();
        }
    }

    private function invoice(Payment $payment): ?TechInvoice
    {
        if ($payment->payable_type !== (new TechInvoice())->getMorphClass() || ! $payment->payable_id) {
            return null;
        }

        return TechInvoice::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
    }
}