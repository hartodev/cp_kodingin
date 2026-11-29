<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppLayout extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'application_id',
        'platform',
        'page_key',
        'name',
        'status',
        'current_version_id',
    ];

    protected $casts = [
        'platform' => Platform::class,
        'status'   => RecordStatus::class,
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AppLayoutVersion::class, 'layout_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(AppLayoutVersion::class, 'current_version_id');
    }
}
