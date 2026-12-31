<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Transaksi PPOB Rinova Pay (W5.2). Nominal rupiah bulat, waktu UTC. */
class PpobTransaction extends Model
{
    public const PENDING_PAYMENT = 'pending_payment';
    public const PAID = 'paid';
    public const PROCESSING = 'processing';
    public const SUCCESS = 'success';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::PENDING_PAYMENT => 'Menunggu pembayaran',
        self::PAID            => 'Dibayar, menunggu proses',
        self::PROCESSING      => 'Sedang diproses',
        self::SUCCESS         => 'Berhasil',
        self::FAILED          => 'Gagal',
        self::CANCELLED       => 'Dibatalkan',
    ];

    public const STATUS_CLASSES = [
        self::PENDING_PAYMENT => 'pending',
        self::PAID            => 'pending',
        self::PROCESSING      => 'pending',
        self::SUCCESS         => 'verified',
        self::FAILED          => 'inactive',
        self::CANCELLED       => 'inactive',
    ];

    protected $guarded = [];

    protected $casts = [
        'base_price'      => 'integer',
        'sell_price'      => 'integer',
        'provider_price'  => 'integer',
        'attempts'        => 'integer',
        'sent_at'         => 'datetime',
        'last_checked_at' => 'datetime',
        'completed_at'    => 'datetime',
        'refunded_at'     => 'datetime',
        'meta'            => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PpobProduct::class, 'ppob_product_id');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by')->withTrashed();
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->latest('id');
    }

    public function scopeOwnedBy(Builder $query, ?int $userId): Builder
    {
        return $query->where('user_id', $userId ?? 0);
    }

    public function statusLabel(): string
    {
        if ($this->status === self::FAILED && $this->refund_status === 'needed') {
            return 'Gagal, dana akan dikembalikan';
        }
        if ($this->status === self::FAILED && $this->refund_status === 'done') {
            return 'Gagal, dana sudah dikembalikan';
        }

        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return self::STATUS_CLASSES[$this->status] ?? 'pending';
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::SUCCESS, self::FAILED, self::CANCELLED], true);
    }

    /** Masih menunggu sesuatu (bayar / proses Digiflazz): halaman perlu polling. */
    public function isWaiting(): bool
    {
        return in_array($this->status, [self::PENDING_PAYMENT, self::PAID, self::PROCESSING], true);
    }
}