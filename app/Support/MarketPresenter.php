<?php

namespace App\Support;

use App\Models\MarketOrder;
use App\Models\MarketProduct;

final class MarketPresenter
{
    public static function product(MarketProduct $p, bool $detail = false): array
    {
        return [
            'id'             => (int) $p->id,
            'slug'           => $p->slug,
            'title'          => $p->title,
            'category'       => $p->category,
            'category_label' => $p->categoryLabel(),
            'summary'        => $p->summary,
            'cover_url'      => $p->coverUrl(),
            'price'          => (int) $p->price,
            'price_label'    => $p->priceLabel(),
            'version'        => $p->version,
            'sales_count'    => (int) $p->sales_count,
            'seller'         => $p->seller ? ['name' => $p->seller->store_name, 'slug' => $p->seller->slug] : null,
        ] + ($detail ? ['description' => $p->description, 'demo_url' => $p->demo_url, 'file_size' => $p->sizeLabel()] : []);
    }

    public static function order(MarketOrder $o): array
    {
        return [
            'id'           => (int) $o->id,
            'number'       => $o->number,
            'product'      => $o->product ? self::product($o->product) : ['title' => $o->product_title],
            'price'        => (int) $o->price,
            'status'       => $o->status,
            'status_label' => $o->statusLabel(),
            'paid_at'      => $o->paid_at?->toIso8601String(),
            'can_download' => $o->status === 'paid' && $o->product?->file_path !== null,
        ];
    }
}