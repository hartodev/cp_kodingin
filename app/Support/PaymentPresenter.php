<?php

namespace App\Support;

use App\Models\Payment;

/** Bentuk JSON pembayaran untuk API mobile dan polling halaman web. */
final class PaymentPresenter
{
    public static function make(Payment $payment, bool $withQr = true): array
    {
        $pending = $payment->isPending();

        return [
            'id'            => (int) $payment->id,
            'number'        => $payment->number,
            'line'          => $payment->line,
            'purpose'       => $payment->purpose,
            'purpose_label' => $payment->purposeLabel(),
            'description'   => $payment->description,
            'amount'        => $payment->total(),
            'amount_label'  => Money::format($payment->total()),
            'method'        => $payment->method,
            'status'        => (string) $payment->status,
            'status_label'  => $payment->statusLabel(),
            'is_paid'       => $payment->isPaid(),
            'is_pending'    => $pending,
            'qr_string'     => $withQr && $pending ? $payment->qr_string : null,
            'qr_url'        => $withQr && $pending ? $payment->qr_url : null,
            'expires_at'    => $payment->expires_at?->toIso8601String(),
            'expires_in'    => $payment->secondsLeft(),
            'paid_at'       => $payment->paid_at?->toIso8601String(),
            'created_at'    => $payment->created_at?->toIso8601String(),
            'instruction'   => match ((string) $payment->status) {
                Payment::PENDING   => 'Scan QR dengan aplikasi e-wallet atau mobile banking yang mendukung QRIS, lalu bayar sesuai nominal.',
                Payment::PAID      => 'Pembayaran diterima. Terima kasih!',
                Payment::EXPIRED   => 'Waktu pembayaran habis. Silakan buat pembayaran baru.',
                Payment::FAILED    => 'Pembayaran gagal. Silakan coba lagi.',
                Payment::CANCELLED => 'Pembayaran dibatalkan.',
                Payment::REFUNDED  => 'Dana sudah dikembalikan.',
                default            => null,
            },
        ];
    }
}