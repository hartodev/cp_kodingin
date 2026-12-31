<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payment\PaymentService;
use App\Support\PaymentPresenter;
use Illuminate\Http\JsonResponse;

/**
 * Halaman pembayaran pengguna (W4.1).
 *   GET /dashboard/payments                 riwayat
 *   GET /dashboard/payments/{payment}       QR + hitung mundur
 *   GET /dashboard/payments/{payment}/status  JSON untuk polling halaman
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index()
    {
        $payments = Payment::ownedBy(auth()->id())->latest('id')->paginate(15);

        return view('user.payments.index', compact('payments'));
    }

    public function show(Payment $payment)
    {
        $this->own($payment);
        $payment = $this->payments->poll($payment);

        return view('user.payments.show', compact('payment'));
    }

    public function status(Payment $payment): JsonResponse
    {
        $this->own($payment);

        return response()->json(['status' => true, 'data' => PaymentPresenter::make($this->payments->poll($payment), false)]);
    }

    private function own(Payment $payment): void
    {
        if ((int) $payment->user_id !== (int) auth()->id()) {
            abort(404);
        }
    }
}