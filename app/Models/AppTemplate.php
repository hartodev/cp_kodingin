<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'application_id',
        'key',
        'name',
        'platform',
        'description',
        'preview_asset_id',
        'is_system',
        'status',
        'current_version_id',
    ];

    protected $casts = [
        'platform'  => Platform::class,
        'status'    => RecordStatus::class,
        'is_system' => 'boolean',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function previewAsset(): BelongsTo
    {
        return $this->belongsTo(AppAsset::class, 'preview_asset_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AppTemplateVersion::class, 'template_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(AppTemplateVersion::class, 'current_version_id');
    }
}
