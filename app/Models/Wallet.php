<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Saldo satu user (W10.1). Hanya diubah lewat App\Services\Wallet\WalletService. */
class Wallet extends Model
{
    protected $guarded = [];

    protected $casts = [
        'balance' => 'integer',
        'held'    => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(WalletMutation::class);
    }

    /** Saldo yang bisa dipakai / ditarik. */
    public function available(): int
    {
        return max(0, (int) $this->balance - (int) $this->held);
    }

    public function isFrozen(): bool
    {
        return $this->status === 'frozen';
    }
}