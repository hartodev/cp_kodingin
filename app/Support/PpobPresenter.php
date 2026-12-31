<?php

namespace App\Support;

use App\Models\PpobProduct;
use App\Models\PpobTransaction;
use Illuminate\Support\Collection;

/** JSON Rinova Pay untuk API mobile dan polling web (W5.2). */
final class PpobPresenter
{
    public static function product(PpobProduct $p): array
    {
        return [
            'sku'          => $p->buyer_sku_code,
            'name'         => $p->product_name,
            'category'     => $p->category,
            'brand'        => $p->brand,
            'price'        => (int) $p->sell_price,
            'price_label'  => Money::format((int) $p->sell_price),
            'description'  => $p->desc,
            'cut_off'      => $p->start_cut_off && $p->end_cut_off && $p->start_cut_off !== $p->end_cut_off
                ? $p->start_cut_off . '-' . $p->end_cut_off : null,
        ];
    }

    /** Kategori -> brand dari produk yang bisa dijual. */
    public static function catalog(): array
    {
        /** @var Collection $rows */
        $rows = PpobProduct::sellable()
            ->selectRaw('category, brand, count(*) as total, min(sell_price) as min_price')
            ->groupBy('category', 'brand')
            ->orderBy('category')->orderBy('brand')
            ->get();

        return $rows->groupBy('category')->map(fn($brands, $category) => [
            'category' => $category,
            'brands'   => $brands->map(fn($b) => [
                'brand'     => $b->brand,
                'total'     => (int) $b->total,
                'min_price' => (int) $b->min_price,
            ])->values()->all(),
        ])->values()->all();
    }

    public static function transaction(PpobTransaction $tx, bool $withPayment = true): array
    {
        $payment = $withPayment ? $tx->payments()->first() : null;

        return [
            'id'            => (int) $tx->id,
            'number'        => $tx->number,
            'product'       => [
                'sku'      => $tx->buyer_sku_code,
                'name'     => $tx->product_name,
                'category' => $tx->category,
                'brand'    => $tx->brand,
            ],
            'customer_no'   => $tx->customer_no,
            'price'         => (int) $tx->sell_price,
            'price_label'   => Money::format((int) $tx->sell_price),
            'status'        => $tx->status,
            'status_label'  => $tx->statusLabel(),
            'is_waiting'    => $tx->isWaiting(),
            'sn'            => $tx->status === PpobTransaction::SUCCESS ? $tx->sn : null,
            'message'       => $tx->message,
            'refund_status' => $tx->refund_status,
            'payment'       => $payment ? PaymentPresenter::make($payment, $payment->isPending()) : null,
            'created_at'    => $tx->created_at?->toIso8601String(),
            'completed_at'  => $tx->completed_at?->toIso8601String(),
        ];
    }
}