<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppDataSource extends Model
{
    protected $fillable = [
        'application_id',
        'key',
        'name',
        'kind',
        'endpoint',
        'method',
        'params_schema',
        'requires_auth',
        'cache_ttl',
        'status',
    ];

    protected $casts = [
        'params_schema' => 'array',
        'requires_auth' => 'boolean',
        'cache_ttl'     => 'integer',
        'status'        => RecordStatus::class,
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
