<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Seller Rinova Market (W8.1). */
class MarketSeller extends Model
{
    public const STATUSES = [
        'pending'   => 'Menunggu verifikasi',
        'approved'  => 'Aktif',
        'rejected'  => 'Ditolak',
        'suspended' => 'Dibekukan',
    ];

    protected $guarded = [];

    protected $casts = [
        'commission_percent' => 'integer',
        'approved_at'        => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function products(): HasMany
    {
        return $this->hasMany(MarketProduct::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(MarketOrder::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(MarketLedger::class)->latest('id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'approved' => 'verified',
            'pending'  => 'pending',
            default    => 'inactive',
        };
    }

    /** Saldo total (termasuk yang masih ditahan). */
    public function balance(): int
    {
        $credit = (int) MarketLedger::where('market_seller_id', $this->id)->where('type', 'credit')->sum('amount');
        $debit = (int) MarketLedger::where('market_seller_id', $this->id)->where('type', 'debit')->sum('amount');

        return $credit - $debit;
    }

    /** Saldo yang sudah melewati masa tahan dan bisa ditarik. */
    public function availableBalance(): int
    {
        $credit = (int) MarketLedger::where('market_seller_id', $this->id)->where('type', 'credit')
            ->where(fn($q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()))->sum('amount');
        $debit = (int) MarketLedger::where('market_seller_id', $this->id)->where('type', 'debit')->sum('amount');

        return max(0, $credit - $debit);
    }
}