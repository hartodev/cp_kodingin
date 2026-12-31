<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Invoice Rinova Tech (W6.2): DP, pelunasan, atau tagihan lain. */
class TechInvoice extends Model
{
    public const TYPES = [
        'dp'    => 'Uang muka (DP)',
        'final' => 'Pelunasan',
        'full'  => 'Pembayaran penuh',
        'other' => 'Tagihan lain',
    ];

    public const STATUSES = [
        'unpaid'    => 'Belum dibayar',
        'paid'      => 'Lunas',
        'cancelled' => 'Dibatalkan',
        'refunded'  => 'Dikembalikan',
    ];

    protected $guarded = [];

    protected $casts = [
        'amount'   => 'integer',
        'due_date' => 'date',
        'paid_at'  => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(TechProject::class, 'tech_project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by')->withTrashed();
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->latest('id');
    }

    public function scopeOwnedBy(Builder $query, ?int $userId): Builder
    {
        return $query->where('user_id', $userId ?? 0);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? (string) $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'paid'      => 'verified',
            'unpaid'    => 'pending',
            default     => 'inactive',
        };
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_date
            && \App\Support\Rinova::localTime(now())->format('Y-m-d') > $this->due_date->format('Y-m-d');
    }
}