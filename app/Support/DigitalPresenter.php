<?php

namespace App\Support;

use App\Models\DigitalOrder;
use App\Models\DigitalProduct;

final class DigitalPresenter
{
    public static function product(DigitalProduct $p, bool $detail = false): array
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
            'is_free'        => $p->isFree(),
            'version'        => $p->version,
            'file_size'      => $p->sizeLabel(),
            'sales_count'    => (int) $p->sales_count,
        ] + ($detail ? ['description' => $p->description] : []);
    }

    public static function order(DigitalOrder $o): array
    {
        return [
            'id'           => (int) $o->id,
            'number'       => $o->number,
            'product'      => $o->product ? self::product($o->product) : ['title' => $o->product_title],
            'price'        => (int) $o->price,
            'status'       => $o->status,
            'status_label' => $o->statusLabel(),
            'paid_at'      => $o->paid_at?->toIso8601String(),
            'downloads'    => (int) $o->downloads,
            'can_download' => $o->status === 'paid' && $o->product?->file_path !== null,
        ];
    }
}