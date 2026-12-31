<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechQuotationItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty'        => 'integer',
        'unit_price' => 'integer',
        'amount'     => 'integer',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(TechQuotation::class, 'tech_quotation_id');
    }
}