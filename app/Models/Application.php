<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'key',
        'name',
        'mobile_name',
        'web_name',
        'short_name',
        'tagline',
        'description',
        'app_version',
        'icon_asset_id',
        'status',
    ];

    protected $casts = [
        'status' => RecordStatus::class,
    ];

    public function icon(): BelongsTo
    {
        return $this->belongsTo(AppAsset::class, 'icon_asset_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(AppAsset::class);
    }

    public function brandings(): HasMany
    {
        return $this->hasMany(AppBranding::class);
    }

    public function navigationMenus(): HasMany
    {
        return $this->hasMany(AppNavigationMenu::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(AppTemplate::class);
    }

    public function themes(): HasMany
    {
        return $this->hasMany(AppTheme::class);
    }

    public function layouts(): HasMany
    {
        return $this->hasMany(AppLayout::class);
    }

    public function dataSources(): HasMany
    {
        return $this->hasMany(AppDataSource::class);
    }

    public function platformConfigs(): HasMany
    {
        return $this->hasMany(AppPlatformConfig::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(AppConfigPublication::class);
    }
}
