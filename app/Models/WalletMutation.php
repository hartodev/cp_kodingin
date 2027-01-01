<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Riwayat saldo (W10.1). Tidak pernah diubah, hanya ditambah. */
class WalletMutation extends Model
{
    public const UPDATED_AT = null;

    public const KINDS = [
        'topup'        => 'Isi saldo',
        'topup_refund' => 'Refund isi saldo',
        'ppob'         => 'Beli pulsa / tagihan',
        'ppob_refund'  => 'Pengembalian transaksi gagal',
        'commission'   => 'Komisi',
        'withdraw'     => 'Penarikan',
        'adjust'       => 'Penyesuaian admin',
    ];

    protected $guarded = [];

    protected $casts = [
        'amount'        => 'integer',
        'balance_after' => 'integer',
        'held_after'    => 'integer',
        'created_at'    => 'datetime',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? (string) $this->kind;
    }

    /** +1 menambah saldo, -1 mengurangi, 0 hanya menahan / melepas. */
    public function sign(): int
    {
        return match ($this->type) {
            'credit' => 1,
            'debit'  => -1,
            default  => 0,
        };
    }
}