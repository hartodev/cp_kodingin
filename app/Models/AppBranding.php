<?php

namespace App\Models;

use App\Enums\Platform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppBranding extends Model
{
    protected $fillable = ['application_id', 'platform', 'slot', 'asset_id', 'sort_order'];

    protected $casts = [
        'platform' => Platform::class,
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AppAsset::class, 'asset_id');
    }
}
