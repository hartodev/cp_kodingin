<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;

class AppComponentDefinition extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
        'category',
        'platforms',
        'properties_schema',
        'default_config',
        'schema_version',
        'is_container',
        'status',
    ];

    protected $casts = [
        'platforms'         => 'array',
        'properties_schema' => 'array',
        'default_config'    => 'array',
        'schema_version'    => 'integer',
        'is_container'      => 'boolean',
        'status'            => RecordStatus::class,
    ];
}
