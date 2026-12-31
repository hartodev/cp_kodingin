<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Contact;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use App\Models\YoutubeVerification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Angka dashboard admin. Dihitung sekali lalu disimpan di cache 2 menit.
 * Semua batas hari dan bulan dihitung dalam WIB, lalu diubah ke UTC
 * untuk query (database tetap UTC).
 */
final class AdminDashboard
{
    public const CACHE_KEY = 'rinova.admin.dashboard';

    public const TTL = 120;

    public const DAYS = 30;

    public static function data(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::TTL, fn () => self::build());
        } catch (Throwable) {
            return self::build();
        }
    }

    public static function flush(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // abaikan
        }
    }

    public static function build(): array
    {
        $tz = Rinova::timezone();
        $now = Carbon::now($tz);
        $monthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonthNoOverflow();
        $sameDayLastMonth = $lastMonthStart->copy()->addSeconds($monthStart->diffInSeconds($now));
        $utc = fn (Carbon $c) => $c->copy()->utc();

        $members = User::query()->where('role', 'user');
        $ordersThisMonth = Order::where('created_at', '>=', $utc($monthStart))->count();
        $ordersLastMonth = Order::whereBetween('created_at', [$utc($lastMonthStart), $utc($sameDayLastMonth)])->count();

        $stats = [
            'members' => (clone $members)->count(),
            'members_new' => (clone $members)->where('created_at', '>=', $utc($monthStart))->count(),
            'courses' => Course::count(),
            'courses_active' => Course::where('status', 'active')->count(),
            'enrollments' => Enrollment::where('have_access', true)->count(),
            'enrollments_new' => Enrollment::where('have_access', true)->where('created_at', '>=', $utc($monthStart))->count(),
            'orders_month' => $ordersThisMonth,
            'orders_last_month' => $ordersLastMonth,
            'orders_trend' => self::trend($ordersThisMonth, $ordersLastMonth),
            'orders_verified_month' => Order::where('status', 'verified')->where('created_at', '>=', $utc($monthStart))->count(),
            'pending_verif' => YoutubeVerification::where('status', 'pending')->count(),
            'unread_contacts' => Contact::where('is_read', false)->count(),
        ];

        return [
            'generated_at' => $now->toIso8601String(),
            'month_label' => $now->translatedFormat('F Y'),
            'stats' => $stats,
            'chart' => self::chart($now),
        ];
    }

    /** Persen naik/turun dibanding periode yang sama bulan lalu. null = tidak bisa dibandingkan. */
    public static function trend(int $now, int $before): ?int
    {
        if ($before === 0) {
            return $now === 0 ? 0 : null;
        }

        return (int) round(($now - $before) / $before * 100);
    }

    /** Order dan user baru per hari selama 30 hari terakhir (hari WIB). */
    private static function chart(Carbon $now): array
    {
        $start = $now->copy()->startOfDay()->subDays(self::DAYS - 1);
        $days = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $d = $start->copy()->addDays($i);
            $days[$d->format('Y-m-d')] = ['date' => $d->format('Y-m-d'), 'label' => $d->translatedFormat('d M'), 'orders' => 0, 'users' => 0];
        }

        $since = $start->copy()->utc();
        $bucket = function (iterable $times, string $field) use (&$days): void {
            foreach ($times as $t) {
                $key = Rinova::localTime($t)?->format('Y-m-d');
                if ($key !== null && isset($days[$key])) {
                    $days[$key][$field]++;
                }
            }
        };

        $bucket(Order::where('created_at', '>=', $since)->pluck('created_at'), 'orders');
        $bucket(User::where('role', 'user')->where('created_at', '>=', $since)->pluck('created_at'), 'users');

        $rows = array_values($days);
        $max = max(1, ...array_map(fn ($r) => max($r['orders'], $r['users']), $rows));

        return [
            'rows' => $rows,
            'max' => $max,
            'total_orders' => array_sum(array_column($rows, 'orders')),
            'total_users' => array_sum(array_column($rows, 'users')),
        ];
    }

    /** Daftar pendek untuk panel dashboard (tidak di-cache, selalu terbaru). */
    public static function lists(User $viewer): array
    {
        return [
            'pendingVerifications' => $viewer->can('academy.verifikasi')
                ? YoutubeVerification::with('user')->where('status', 'pending')->oldest()->limit(5)->get()
                : collect(),
            'unreadContacts' => $viewer->can('pesan.kelola')
                ? Contact::where('is_read', false)->latest()->limit(5)->get()
                : collect(),
            'latestOrders' => $viewer->can('academy.order')
                ? Order::with('user')->withCount('items')->latest()->limit(6)->get()
                : collect(),
            'latestUsers' => $viewer->can('pengguna.lihat')
                ? User::where('role', 'user')->latest()->limit(6)->get()
                : collect(),
            'popularCourses' => $viewer->can('academy.kelola')
                ? Course::withCount(['enrollments' => fn ($q) => $q->where('have_access', true)])
                    ->orderByDesc('enrollments_count')->limit(5)->get()
                : collect(),
            'activities' => $viewer->can('auditlog.lihat')
                ? ActivityLog::with('user')->latest('id')->limit(8)->get()
                : collect(),
        ];
    }
}