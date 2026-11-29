<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppThemeVersion extends Model
{
    protected $fillable = [
        'theme_id',
        'version_number',
        'schema_version',
        'tokens',
        'status',
        'draft_slot',
        'change_note',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'tokens'       => 'array',
        'status'       => VersionStatus::class,
        'published_at' => 'datetime',
    ];

    public function theme(): BelongsTo
    {
        return $this->belongsTo(AppTheme::class, 'theme_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
