<?php

namespace App\Contracts;

use App\Models\Payment;

/**
 * Penerima kabar pembayaran untuk satu "purpose" (course_order, ppob, invoice, ...).
 * Dipanggil di dalam transaksi database yang sama dengan perubahan status,
 * jadi bila handler gagal, status pembayaran ikut dibatalkan dan Midtrans akan mengirim ulang.
 * Handler WAJIB aman dipanggil lebih dari sekali (idempoten).
 */
interface PaymentHandler
{
    /** Pembayaran lunas. */
    public function paid(Payment $payment): void;

    /** Pembayaran berakhir tanpa lunas (expired, failed, cancelled) atau dikembalikan (refunded). */
    public function closed(Payment $payment): void;
}