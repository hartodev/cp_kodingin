<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppTheme extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'application_id',
        'platform',
        'key',
        'name',
        'is_default',
        'status',
        'current_version_id',
    ];

    protected $casts = [
        'platform'   => Platform::class,
        'status'     => RecordStatus::class,
        'is_default' => 'boolean',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AppThemeVersion::class, 'theme_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(AppThemeVersion::class, 'current_version_id');
    }
}
