<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppLayoutVersion extends Model
{
    protected $fillable = [
        'layout_id',
        'version_number',
        'schema_version',
        'structure',
        'status',
        'draft_slot',
        'change_note',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'structure'    => 'array',
        'status'       => VersionStatus::class,
        'published_at' => 'datetime',
    ];

    public function layout(): BelongsTo
    {
        return $this->belongsTo(AppLayout::class, 'layout_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
