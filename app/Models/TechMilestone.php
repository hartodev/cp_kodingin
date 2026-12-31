<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechMilestone extends Model
{
    public const STATUSES = [
        'pending'     => 'Belum mulai',
        'in_progress' => 'Dikerjakan',
        'done'        => 'Selesai',
    ];

    protected $guarded = [];

    protected $casts = [
        'due_date' => 'date',
        'done_at'  => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(TechProject::class, 'tech_project_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}