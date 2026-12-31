<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Pengaturan key-value.
 *
 * Semua nilai dibaca sekali lalu disimpan di cache, jadi Setting::get() tidak
 * lagi menjalankan query setiap kali dipanggil. Cache otomatis dihapus setiap
 * ada setting yang disimpan atau dihapus.
 */
class Setting extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'settings.all';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                return static::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            // Tabel belum ada (instalasi baru) atau cache tidak bisa ditulis.
            try {
                return static::query()->pluck('value', 'key')->all();
            } catch (Throwable) {
                return [];
            }
        }
    }

    // -- Helper: ambil value berdasarkan key ------------------------
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allValues();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    // -- Helper: set value berdasarkan key --------------------------
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::flushCache();
    }

    public static function flushCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // abaikan
        }
    }
}