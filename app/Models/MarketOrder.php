<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MarketOrder extends Model
{
    public const STATUSES = [
        'pending'   => 'Menunggu pembayaran',
        'paid'      => 'Lunas',
        'cancelled' => 'Dibatalkan',
        'refunded'  => 'Dikembalikan',
    ];

    protected $guarded = [];

    protected $casts = [
        'price'              => 'integer',
        'commission_percent' => 'integer',
        'commission_amount'  => 'integer',
        'seller_amount'      => 'integer',
        'downloads'          => 'integer',
        'paid_at'            => 'datetime',
        'last_download_at'   => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(MarketSeller::class, 'market_seller_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(MarketProduct::class, 'market_product_id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->latest('id');
    }

    public function scopeOwnedBy(Builder $query, ?int $userId): Builder
    {
        return $query->where('user_id', $userId ?? 0);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'paid'    => 'verified',
            'pending' => 'pending',
            default   => 'inactive',
        };
    }
}