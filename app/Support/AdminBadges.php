<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\YoutubeVerification;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Angka kecil di sidebar dan lonceng notifikasi.
 * Disimpan di cache 60 detik, jadi tidak ada query hitung di setiap halaman.
 */
final class AdminBadges
{
    public const CACHE_KEY = 'rinova.admin.badges';

    public const TTL = 60;

    /** @return array{verifications:int, contacts:int} */
    public static function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::TTL, fn () => self::count());
        } catch (Throwable) {
            return self::count();
        }
    }

    public static function total(): int
    {
        return array_sum(self::all());
    }

    public static function flush(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // abaikan
        }
    }

    /** @return array{verifications:int, contacts:int} */
    private static function count(): array
    {
        try {
            return [
                'verifications' => YoutubeVerification::where('status', 'pending')->count(),
                'contacts' => Contact::where('is_read', false)->count(),
            ];
        } catch (Throwable) {
            return ['verifications' => 0, 'contacts' => 0];
        }
    }
}