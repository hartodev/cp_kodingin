<?php

namespace App\Models;

use App\Enums\Platform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppPlatformConfig extends Model
{
    protected $fillable = [
        'application_id',
        'platform',
        'template_id',
        'theme_id',
        'active_publication_id',
        'has_unpublished_changes',
    ];

    protected $casts = [
        'platform'                => Platform::class,
        'has_unpublished_changes' => 'boolean',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(AppTemplate::class, 'template_id');
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(AppTheme::class, 'theme_id');
    }

    public function activePublication(): BelongsTo
    {
        return $this->belongsTo(AppConfigPublication::class, 'active_publication_id');
    }
}
