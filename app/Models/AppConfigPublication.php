<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\PublicationAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppConfigPublication extends Model
{
    public const UPDATED_AT = null;   // tabel hanya punya created_at

    protected $fillable = [
        'application_id',
        'platform',
        'version_number',
        'action',
        'source_publication_id',
        'template_version_id',
        'theme_version_id',
        'layout_version_ids',
        'schema_version',
        'snapshot',
        'snapshot_hash',
        'published_by',
        'published_at',
        'change_note',
    ];

    protected $casts = [
        'platform'           => Platform::class,
        'action'             => PublicationAction::class,
        'layout_version_ids' => 'array',
        'snapshot'           => 'array',
        'published_at'       => 'datetime',
    ];

    protected static function booted(): void
    {
        // Riwayat publikasi tidak boleh diubah atau dihapus.
        static::updating(fn() => false);
        static::deleting(fn() => false);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function sourcePublication(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_publication_id');
    }

    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(AppTemplateVersion::class, 'template_version_id');
    }

    public function themeVersion(): BelongsTo
    {
        return $this->belongsTo(AppThemeVersion::class, 'theme_version_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
