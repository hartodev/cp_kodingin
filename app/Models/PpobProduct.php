<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Produk PPOB Rinova Pay (W5.1), hasil sinkron daftar harga Digiflazz.
 * Bisa dijual bila: aktif (admin) + status buyer & seller Digiflazz aktif + masih ada di daftar harga.
 */
class PpobProduct extends Model
{
    protected $guarded = [];

    protected $casts = [
        'base_price'            => 'integer',
        'sell_price'            => 'integer',
        'margin_value'          => 'integer',
        'buyer_product_status'  => 'boolean',
        'seller_product_status' => 'boolean',
        'unlimited_stock'       => 'boolean',
        'stock'                 => 'integer',
        'multi'                 => 'boolean',
        'is_active'             => 'boolean',
        'synced_at'             => 'datetime',
        'missing_at'            => 'datetime',
    ];

    /** Bisa dibeli pengguna sekarang. */
    public function scopeSellable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('buyer_product_status', true)
            ->where('seller_product_status', true)
            ->whereNull('missing_at')
            ->where('sell_price', '>', 0)
            ->where(fn($q) => $q->where('unlimited_stock', true)->orWhere('stock', '>', 0));
    }

    public function isSellable(): bool
    {
        return $this->is_active && $this->buyer_product_status && $this->seller_product_status
            && $this->missing_at === null && $this->sell_price > 0
            && ($this->unlimited_stock || (int) $this->stock > 0);
    }

    /** Alasan produk tidak bisa dijual (untuk admin). */
    public function unavailableReason(): ?string
    {
        return match (true) {
            $this->missing_at !== null      => 'Tidak ada lagi di Digiflazz',
            ! $this->is_active              => 'Dinonaktifkan admin',
            ! $this->seller_product_status  => 'Gangguan dari seller',
            ! $this->buyer_product_status   => 'Nonaktif di akun Digiflazz',
            ! $this->unlimited_stock && (int) $this->stock <= 0 => 'Stok habis',
            $this->sell_price <= 0          => 'Harga belum dihitung',
            default                         => null,
        };
    }

    public function margin(): int
    {
        return (int) $this->sell_price - (int) $this->base_price;
    }

    /** Teks margin khusus produk (kosong = ikut aturan kategori/umum). */
    public function marginOverrideLabel(): ?string
    {
        return match ($this->margin_type) {
            'fixed'   => 'Rp ' . number_format((int) $this->margin_value, 0, ',', '.'),
            'percent' => rtrim(rtrim(number_format($this->margin_value / 100, 2, ',', '.'), '0'), ',') . '%',
            default   => null,
        };
    }
}