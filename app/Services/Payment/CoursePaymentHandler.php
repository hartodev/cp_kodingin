<?php

namespace App\Services\Payment;

use App\Contracts\PaymentHandler;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Support\OrderFlow;

/**
 * Pembayaran QRIS order kursus (purpose "course_order").
 *   lunas      -> order verified, akses semua kursus dibuka, notifikasi.
 *   refunded   -> akses dari order ini dicabut, order dibatalkan.
 *   expired / failed / cancelled -> order tetap apa adanya (bisa dibayar ulang / dibatalkan).
 * Dipanggil di dalam transaksi PaymentService; aman dipanggil berulang.
 */
final class CoursePaymentHandler implements PaymentHandler
{
    public function paid(Payment $payment): void
    {
        $order = $this->order($payment);
        if ($order === null || $order->status === 'verified') {
            return;
        }

        OrderFlow::grantAccess($order);
        $order->forceFill(['admin_note' => null])->save();

        Notification::create([
            'user_id' => $order->user_id,
            'title'   => 'Pembayaran Diterima',
            'message' => 'Pembayaran ' . $order->invoice_id . ' berhasil. Kursus sudah bisa dipelajari. Selamat belajar!',
            'url'     => '/dashboard/my-courses',
        ]);
    }

    public function closed(Payment $payment): void
    {
        if ($payment->status !== Payment::REFUNDED) {
            return;
        }

        $order = $this->order($payment);
        if ($order === null) {
            return;
        }

        Enrollment::query()->where('order_id', $order->id)->update(['have_access' => false]);
        $order->forceFill(['status' => 'cancelled', 'admin_note' => 'Dana dikembalikan (refund).'])->save();

        Notification::create([
            'user_id' => $order->user_id,
            'title'   => 'Dana Dikembalikan',
            'message' => 'Pembayaran ' . $order->invoice_id . ' sudah dikembalikan. Akses kursus dari order ini ditutup.',
            'url'     => '/dashboard/payments/' . $payment->id,
        ]);
    }

    private function order(Payment $payment): ?Order
    {
        if ($payment->payable_type !== (new Order())->getMorphClass() || ! $payment->payable_id) {
            return null;
        }

        return Order::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
    }
}