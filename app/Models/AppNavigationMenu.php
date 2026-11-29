<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNavigationMenu extends Model
{
    protected $fillable = ['application_id', 'platform', 'key', 'name', 'items', 'status'];

    protected $casts = [
        'platform' => Platform::class,
        'status'   => RecordStatus::class,
        'items'    => 'array',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
