<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Mutasi saldo seller (W8.1). Tidak pernah diubah, hanya ditambah. */
class MarketLedger extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'market_ledger';

    protected $guarded = [];

    protected $casts = [
        'amount'       => 'integer',
        'available_at' => 'datetime',
        'created_at'   => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(MarketSeller::class, 'market_seller_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}