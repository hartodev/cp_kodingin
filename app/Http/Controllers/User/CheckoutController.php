<?php

namespace App\Http\Controllers\User;

// php artisan make:controller User/CheckoutController

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Payment\PaymentException;
use App\Support\OrderFlow;
use Illuminate\Http\Request;

/**
 * Checkout web (aturan sama dengan API lewat OrderFlow).
 *   POST /dashboard/checkout               {method?: youtube|qris}
 *   GET  /dashboard/checkout/{order}
 *   POST /dashboard/checkout/{order}/pay   buat / buka QR QRIS
 *   POST /dashboard/checkout/{order}/cancel
 */
class CheckoutController extends Controller
{
    // GET /dashboard/checkout/{order}
    public function show(Order $order)
    {
        $this->own($order);

        $order->load(['items.course', 'youtubeVerification']);

        $youtubeSetting = Setting::get('youtube_channel_url');
        $payment = $order->isQris() ? $order->payments()->first() : null;

        return view('user.checkout', compact('order', 'youtubeSetting', 'payment'));
    }

    // POST /dashboard/checkout
    public function store(Request $request)
    {
        $request->validate(['method' => 'nullable|in:youtube,qris']);

        $user  = auth()->user();
        $carts = Cart::with('course')
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn(Cart $cart) => $cart->course !== null)
            ->values();

        if ($carts->isEmpty()) {
            return back()->with('error', 'Keranjang kamu kosong. Tambahkan kursus terlebih dahulu.');
        }

        $enrolled = OrderFlow::enrolledCourseIds($user);
        $open     = OrderFlow::openOrderCourseIds($user);

        foreach ($carts as $cart) {
            if ($reason = OrderFlow::blockReason($user, $cart->course, $enrolled, $open)) {
                return back()->with('error', '"' . $cart->course->title . '": ' . $reason);
            }
        }

        $courses = $carts->map(fn(Cart $cart) => $cart->course)->values();
        [$method, $error] = OrderFlow::resolveMethod($courses, $request->input('method'));

        if ($method === null) {
            return back()->with('error', $error);
        }

        $order = OrderFlow::createOrder($user, $courses, $method);

        if ($order->status === 'verified') {
            return redirect()->route('user.my-courses')->with('success', 'Kursus berhasil ditambahkan. Selamat belajar!');
        }

        if ($order->isQris()) {
            return $this->toPayment($order);
        }

        return redirect()->route('user.checkout.show', $order)
            ->with('success', 'Order berhasil dibuat! Silakan lanjutkan verifikasi subscribe YouTube.');
    }

    // POST /dashboard/checkout/{order}/pay
    public function pay(Order $order)
    {
        $this->own($order);

        if (! OrderFlow::canPay($order)) {
            return redirect()->route('user.checkout.show', $order)->with('error', 'Order ini tidak perlu dibayar dengan QRIS.');
        }

        return $this->toPayment($order);
    }

    // POST /dashboard/checkout/{order}/cancel
    public function cancel(Order $order)
    {
        $this->own($order);

        if (! OrderFlow::canCancel($order)) {
            return back()->with('error', $order->status === 'waiting_verification'
                ? 'Order sedang diverifikasi admin dan tidak bisa dibatalkan.'
                : 'Order ini tidak bisa dibatalkan.');
        }

        OrderFlow::cancel($order, auth()->user(), true);

        return redirect()->route('user.cart')->with('success', 'Order ' . $order->invoice_id . ' dibatalkan. Kursus dikembalikan ke keranjang.');
    }

    private function toPayment(Order $order)
    {
        try {
            $payment = OrderFlow::startPayment($order);
        } catch (PaymentException $e) {
            return redirect()->route('user.checkout.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->route('user.payments.show', $payment)
            ->with('success', 'Silakan scan QRIS untuk membayar order ' . $order->invoice_id . '.');
    }

    private function own(Order $order): void
    {
        if ((int) $order->user_id !== (int) auth()->id()) {
            abort(403);
        }
    }
}