<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat kejadian satu pembayaran: dibuat, notifikasi Midtrans, cek status, aksi admin.
 * Data mentah disimpan tanpa kunci rahasia (signature_key dibuang).
 */
class PaymentEvent extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_LABELS = [
        'created'         => 'Tagihan dibuat',
        'charge_failed'   => 'Gagal membuat QR',
        'notify'          => 'Notifikasi Midtrans',
        'notify_rejected' => 'Notifikasi ditolak',
        'check'           => 'Cek status',
        'amount_mismatch' => 'Nominal tidak cocok',
        'expired_local'   => 'Kedaluwarsa (sistem)',
        'cancel'          => 'Dibatalkan',
        'admin'           => 'Aksi admin',
    ];

    protected $guarded = [];

    protected $casts = [
        'data'       => 'array',
        'created_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? (string) $this->type;
    }
}