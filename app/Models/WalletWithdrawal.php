<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penarikan saldo ke rekening (W10.1). */
class WalletWithdrawal extends Model
{
    public const STATUSES = [
        'requested' => 'Diajukan',
        'approved'  => 'Disetujui, menunggu transfer',
        'paid'      => 'Sudah ditransfer',
        'rejected'  => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    public const OPEN = ['requested', 'approved'];

    protected $guarded = [];

    protected $casts = [
        'amount'      => 'integer',
        'approved_at' => 'datetime',
        'paid_at'     => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'paid'                  => 'verified',
            'requested', 'approved' => 'pending',
            default                 => 'inactive',
        };
    }
}