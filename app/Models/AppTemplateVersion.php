<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppTemplateVersion extends Model
{
    protected $fillable = [
        'template_id',
        'version_number',
        'schema_version',
        'supported_components',
        'layout_config',
        'theme_config',
        'navigation_config',
        'status',
        'draft_slot',
        'change_note',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'supported_components' => 'array',
        'layout_config'        => 'array',
        'theme_config'         => 'array',
        'navigation_config'    => 'array',
        'status'               => VersionStatus::class,
        'published_at'         => 'datetime',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(AppTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
