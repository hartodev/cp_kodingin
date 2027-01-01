<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Isi saldo lewat QRIS (W10.1). */
class WalletTopup extends Model
{
    public const STATUSES = [
        'pending'   => 'Menunggu pembayaran',
        'paid'      => 'Berhasil',
        'expired'   => 'Kedaluwarsa',
        'failed'    => 'Gagal',
        'cancelled' => 'Dibatalkan',
        'refunded'  => 'Dikembalikan',
    ];

    protected $guarded = [];

    protected $casts = [
        'amount'  => 'integer',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}