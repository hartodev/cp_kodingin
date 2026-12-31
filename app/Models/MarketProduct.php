<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** Produk aplikasi dari seller (W8.1). */
class MarketProduct extends Model
{
    public const CATEGORIES = [
        'web_app'    => 'Aplikasi web',
        'mobile_app' => 'Aplikasi mobile',
        'plugin'     => 'Plugin / modul',
        'script'     => 'Script / bot',
        'other'      => 'Lainnya',
    ];

    public const STATUSES = [
        'draft'    => 'Draft',
        'review'   => 'Menunggu review',
        'approved' => 'Tayang',
        'rejected' => 'Ditolak',
        'archived' => 'Diarsipkan',
    ];

    protected $guarded = [];

    protected $casts = [
        'price'           => 'integer',
        'file_size'       => 'integer',
        'sales_count'     => 'integer',
        'downloads_count' => 'integer',
        'reviewed_at'     => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(MarketSeller::class, 'market_seller_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(MarketOrder::class);
    }

    /** Tayang di katalog: produk disetujui + seller aktif + ada file. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereNotNull('file_path')
            ->whereHas('seller', fn($s) => $s->where('status', 'approved'));
    }

    public function isListed(): bool
    {
        return $this->status === 'approved' && $this->file_path && $this->seller?->isApproved();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'approved' => 'verified',
            'review', 'draft' => 'pending',
            default => 'inactive',
        };
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? (string) $this->category;
    }

    public function priceLabel(): string
    {
        return \App\Support\Money::format((int) $this->price);
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? Storage::disk('public')->url($this->cover) : null;
    }

    public function sizeLabel(): string
    {
        $b = (int) $this->file_size;
        if ($b <= 0) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = min((int) floor(log($b, 1024)), 3);

        return number_format($b / (1024 ** $i), $i ? 1 : 0, ',', '.') . ' ' . $units[$i];
    }

    public function ownedBy(?User $user): ?MarketOrder
    {
        if ($user === null) {
            return null;
        }

        return $this->orders()->where('user_id', $user->id)->where('status', 'paid')->latest('id')->first();
    }
}