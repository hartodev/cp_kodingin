<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Services\Market\MarketService;
use RuntimeException;

/** Pembelian Rinova Market untuk member (W8.1). */
class MarketController extends Controller
{
    public function __construct(private readonly MarketService $market) {}

    public function purchases()
    {
        $orders = MarketOrder::ownedBy(auth()->id())->with('product.seller')->latest('id')->paginate(20);

        return view('user.market.purchases', compact('orders'));
    }

    public function buy(MarketProduct $product)
    {
        try {
            [$order, $payment] = $this->market->buy(auth()->user(), $product);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $payment
            ? redirect()->route('user.payments.show', $payment)->with('success', 'Scan QRIS untuk membeli ' . $product->title . '.')
            : redirect()->route('user.market.purchases')->with('success', 'Kamu sudah memiliki ' . $product->title . '.');
    }

    public function download(MarketOrder $order)
    {
        abort_if((int) $order->user_id !== (int) auth()->id(), 404);

        return $this->market->download($order);
    }
}