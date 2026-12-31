<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** Produk digital Rinova Digital (W7.1). */
class DigitalProduct extends Model
{
    public const CATEGORIES = [
        'template'    => 'Template',
        'source_code' => 'Source code',
        'ebook'       => 'E-book',
        'design'      => 'Aset desain',
        'other'       => 'Lainnya',
    ];

    public const STATUSES = [
        'draft'    => 'Draft',
        'active'   => 'Dijual',
        'inactive' => 'Nonaktif',
    ];

    protected $guarded = [];

    protected $casts = [
        'price'           => 'integer',
        'file_size'       => 'integer',
        'sales_count'     => 'integer',
        'downloads_count' => 'integer',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(DigitalOrder::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->whereNotNull('file_path');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isFree(): bool
    {
        return (int) $this->price === 0;
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? 'GRATIS' : \App\Support\Money::format((int) $this->price);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? (string) $this->category;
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

    public function ownedBy(?User $user): ?DigitalOrder
    {
        if ($user === null) {
            return null;
        }

        return $this->orders()->where('user_id', $user->id)->where('status', 'paid')->latest('id')->first();
    }
}