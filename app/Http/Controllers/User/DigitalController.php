<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\DigitalOrder;
use App\Models\DigitalProduct;
use App\Services\Digital\DigitalService;
use App\Services\Payment\PaymentException;
use RuntimeException;

/**
 * Rinova Digital untuk member (W7.1).
 *   GET  /dashboard/digital                     produk yang dimiliki
 *   POST /dashboard/digital/{product}/buy       gratis -> langsung; berbayar -> QRIS
 *   GET  /dashboard/digital/orders/{order}/download
 */
class DigitalController extends Controller
{
    public function __construct(private readonly DigitalService $digital) {}

    public function index()
    {
        $orders = DigitalOrder::ownedBy(auth()->id())->with('product')->latest('id')->paginate(20);

        return view('user.digital.index', compact('orders'));
    }

    public function buy(DigitalProduct $product)
    {
        try {
            [$order, $payment] = $this->digital->buy(auth()->user(), $product);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($payment) {
            return redirect()->route('user.payments.show', $payment)->with('success', 'Scan QRIS untuk membeli ' . $product->title . '.');
        }

        return redirect()->route('user.digital.index')->with('success', $product->title . ' sudah ada di Produk Digital Saya.');
    }

    public function download(DigitalOrder $order)
    {
        abort_if((int) $order->user_id !== (int) auth()->id(), 404);

        return $this->digital->download($order);
    }
}