<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aturan transaksi bersama untuk API keranjang, wishlist, checkout, dan order.
 *
 * Alur order (sama dengan web):
 *   pending -> (kirim bukti subscribe) -> waiting_verification -> verified / failed
 *   pending / failed -> cancelled (dibatalkan pengguna)
 *   failed -> (kirim ulang bukti) -> waiting_verification
 *
 * Kursus yang TIDAK mewajibkan subscribe (require_youtube_subscribe = false) langsung
 * dibuka saat checkout bila semua kursus di order tersebut tidak mewajibkan subscribe.
 */
final class OrderFlow
{
    /** Order yang masih berjalan (kursusnya tidak boleh dipesan lagi). */
    public const OPEN_STATUSES = ['pending', 'waiting_verification'];

    /** Order yang masih perlu tindakan pengguna / admin. */
    public const ACTIVE_STATUSES = ['pending', 'waiting_verification', 'failed'];

    /** Id kursus yang sedang ada di order berjalan milik pengguna. */
    public static function openOrderCourseIds(User $user): Collection
    {
        return Order::query()
            ->where('orders.user_id', $user->id)
            ->whereIn('orders.status', self::OPEN_STATUSES)
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->pluck('order_items.course_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();
    }

    /** Id kursus yang sudah dimiliki (akses aktif). */
    public static function enrolledCourseIds(User $user): Collection
    {
        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('have_access', true)
            ->pluck('course_id')
            ->map(fn($id) => (int) $id)
            ->values();
    }

    /**
     * Alasan kursus tidak bisa dipesan, atau null bila boleh.
     * $enrolled dan $open boleh diisi agar tidak query berulang dalam daftar.
     */
    public static function blockReason(User $user, Course $course, ?Collection $enrolled = null, ?Collection $open = null): ?string
    {
        if ($course->status !== 'active') {
            return 'Kursus sudah tidak tersedia.';
        }

        $enrolled ??= self::enrolledCourseIds($user);
        if ($enrolled->contains((int) $course->id)) {
            return 'Kamu sudah memiliki akses ke kursus ini.';
        }

        $open ??= self::openOrderCourseIds($user);
        if ($open->contains((int) $course->id)) {
            return 'Kursus ini sedang dalam order yang belum selesai.';
        }

        return null;
    }

    /**
     * Buat order dari daftar kursus (sudah diperiksa blockReason).
     * Kursus yang dipesan dihapus dari keranjang. Nomor invoice bentrok -> diulang.
     */
    public static function createOrder(User $user, Collection $courses): Order
    {
        $autoApprove = $courses->every(fn(Course $c) => ! $c->require_youtube_subscribe);

        return UniqueRetry::run(fn() => DB::transaction(function () use ($user, $courses, $autoApprove) {
            $order = Order::create([
                'invoice_id' => Order::generateInvoiceId(),
                'user_id'    => $user->id,
                'status'     => 'pending',
            ]);

            foreach ($courses as $course) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'course_id'    => $course->id,
                    'course_title' => $course->title,
                ]);
            }

            Cart::query()
                ->where('user_id', $user->id)
                ->whereIn('course_id', $courses->pluck('id'))
                ->delete();

            if ($autoApprove) {
                self::grantAccess($order, $courses);

                Notification::create([
                    'user_id' => $user->id,
                    'title'   => 'Kursus Berhasil Ditambahkan',
                    'message' => 'Kursus sudah masuk ke Kursus Saya. Selamat belajar!',
                    'url'     => '/dashboard/my-courses',
                ]);
            }

            return $order;
        }));
    }

    /** Order langsung verified tanpa verifikasi YouTube (kursus tidak mewajibkan subscribe). */
    private static function grantAccess(Order $order, Collection $courses): void
    {
        $order->update(['status' => 'verified', 'verified_at' => now()]);

        foreach ($courses as $course) {
            $enrollment = Enrollment::firstOrCreate(
                ['user_id' => $order->user_id, 'course_id' => $course->id],
                ['order_id' => $order->id, 'have_access' => true, 'enrolled_at' => now()]
            );

            if (! $enrollment->have_access) {
                $enrollment->update(['have_access' => true, 'enrolled_at' => now()]);
            }
        }
    }

    public static function canSubmitVerification(Order $order): bool
    {
        if (! in_array($order->status, ['pending', 'failed'], true)) {
            return false;
        }

        $verification = $order->youtubeVerification;

        return $verification === null || $verification->status !== 'pending';
    }

    public static function canCancel(Order $order): bool
    {
        return in_array($order->status, ['pending', 'failed'], true);
    }
}