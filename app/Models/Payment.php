<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Pembayaran pusat RINOVA (W4.1). Satu baris = satu tagihan QRIS ke Midtrans.
 *
 * Status:
 *   pending   -> menunggu dibayar (QR aktif)
 *   paid      -> lunas (settlement)
 *   expired   -> lewat batas waktu
 *   failed    -> gagal / ditolak
 *   cancelled -> dibatalkan
 *   refunded  -> dana dikembalikan
 *
 * Nominal dalam rupiah bulat. Waktu disimpan UTC, tampil WIB.
 */
class Payment extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const EXPIRED = 'expired';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';

    public const STATUS_LABELS = [
        self::PENDING   => 'Menunggu pembayaran',
        self::PAID      => 'Lunas',
        self::EXPIRED   => 'Kedaluwarsa',
        self::FAILED    => 'Gagal',
        self::CANCELLED => 'Dibatalkan',
        self::REFUNDED  => 'Dikembalikan',
    ];

    /** Kelas warna status untuk tampilan admin/user. */
    public const STATUS_CLASSES = [
        self::PENDING   => 'pending',
        self::PAID      => 'verified',
        self::EXPIRED   => 'inactive',
        self::FAILED    => 'inactive',
        self::CANCELLED => 'inactive',
        self::REFUNDED  => 'pending',
    ];

    public const PURPOSE_LABELS = [
        'test'         => 'Uji coba',
        'course_order' => 'Order kursus',
        'ppob'         => 'Rinova Pay',
        'invoice'      => 'Invoice Rinova Tech',
        'digital'      => 'Produk digital',
        'market'       => 'Rinova Market',
        'tech_invoice' => 'Invoice Rinova Tech',
        'wallet_topup' => 'Isi saldo',
    ];

    protected $guarded = [];

    protected $hidden = ['qr_string'];

    protected $casts = [
        'amount'          => 'integer',
        'fee'             => 'integer',
        'meta'            => 'array',
        'expires_at'      => 'datetime',
        'paid_at'         => 'datetime',
        'last_checked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->orderBy('id');
    }

    public function scopeOwnedBy(Builder $query, ?int $userId): Builder
    {
        return $query->where('user_id', $userId ?? 0);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function total(): int
    {
        return (int) $this->amount + (int) $this->fee;
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /** Sudah selesai (tidak akan berubah lagi kecuali refund atau bayar terlambat). */
    public function isFinal(): bool
    {
        return $this->status !== self::PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return self::STATUS_CLASSES[$this->status] ?? 'pending';
    }

    public function purposeLabel(): string
    {
        return self::PURPOSE_LABELS[$this->purpose] ?? ucfirst(str_replace('_', ' ', (string) $this->purpose));
    }

    /** Sisa detik sebelum QR kedaluwarsa (0 bila sudah lewat / bukan pending). */
    public function secondsLeft(): int
    {
        if (! $this->isPending() || $this->expires_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}