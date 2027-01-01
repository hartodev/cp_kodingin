<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\TechLead;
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

    private static function safeCount(callable $fn): int
    {
        try {
            return (int) $fn();
        } catch (Throwable) {
            return 0; // tabel belum ada (sebelum migrate)
        }
    }

    /** @return array{verifications:int, contacts:int, tech_leads:int} */
    private static function count(): array
    {
        try {
            return [
                'verifications' => YoutubeVerification::where('status', 'pending')->count(),
                'contacts' => Contact::where('is_read', false)->count(),
                'tech_leads' => self::safeCount(fn () => TechLead::where('status', 'new')->count()),
                'market_sellers' => self::safeCount(fn () => \App\Models\MarketSeller::where('status', 'pending')->count()),
                'market_review' => self::safeCount(fn () => \App\Models\MarketProduct::where('status', 'review')->count()),
                'market_withdrawals' => self::safeCount(fn () => \App\Models\MarketWithdrawal::whereIn('status', ['requested', 'approved'])->count()),
                'wallet_withdrawals' => self::safeCount(fn () => \App\Models\WalletWithdrawal::whereIn('status', ['requested', 'approved'])->count()),
            ];
        } catch (Throwable) {
            return ['verifications' => 0, 'contacts' => 0, 'tech_leads' => 0, 'market_sellers' => 0, 'market_review' => 0, 'market_withdrawals' => 0, 'wallet_withdrawals' => 0];
        }
    }
}