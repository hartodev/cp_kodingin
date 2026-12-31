<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Proyek Rinova Tech (W6.2). */
class TechProject extends Model
{
    public const STATUSES = [
        'waiting_dp'  => 'Menunggu DP',
        'in_progress' => 'Dikerjakan',
        'review'      => 'Uji coba klien',
        'completed'   => 'Selesai',
        'cancelled'   => 'Dibatalkan',
    ];

    protected $guarded = [];

    protected $casts = [
        'contract_value' => 'integer',
        'progress'       => 'integer',
        'start_date'     => 'date',
        'due_date'       => 'date',
        'completed_at'   => 'datetime',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(TechQuotation::class, 'tech_quotation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id')->withTrashed();
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(TechMilestone::class)->orderBy('sort')->orderBy('id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TechProjectUpdate::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(TechInvoice::class)->orderBy('id');
    }

    public function scopeOwnedBy(Builder $query, ?int $userId): Builder
    {
        return $query->where('user_id', $userId ?? 0);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'completed' => 'verified',
            'cancelled' => 'inactive',
            default     => 'pending',
        };
    }

    public function paidTotal(): int
    {
        return (int) $this->invoices()->where('status', 'paid')->sum('amount');
    }

    /** Nilai kontrak yang belum ditagihkan (invoice belum dibatalkan dihitung). */
    public function unbilled(): int
    {
        $billed = (int) $this->invoices()->whereIn('status', ['unpaid', 'paid'])->sum('amount');

        return max(0, (int) $this->contract_value - $billed);
    }
}