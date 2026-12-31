<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aturan transaksi bersama untuk web dan API (keranjang, checkout, order).
 *
 * Satu order memakai SATU metode (W4.2):
 *   free    -> akses langsung dibuka saat checkout (semua kursus gratis)
 *   youtube -> pending -> (kirim bukti subscribe) -> waiting_verification -> verified / failed
 *   qris    -> pending -> (bayar QRIS, status dari Midtrans) -> verified
 *              QR kedaluwarsa: order tetap pending, bisa dibayar ulang atau dibatalkan.
 * pending / failed -> cancelled (dibatalkan pengguna; QR yang masih aktif ikut ditutup)
 */
final class OrderFlow
{
    public const METHOD_FREE = 'free';
    public const METHOD_YOUTUBE = 'youtube';
    public const METHOD_QRIS = 'qris';

    public const METHOD_LABELS = [
        self::METHOD_FREE    => 'Gratis',
        self::METHOD_YOUTUBE => 'Subscribe YouTube',
        self::METHOD_QRIS    => 'QRIS',
    ];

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

    /** QRIS bisa dipakai di server ini (kunci Midtrans terisi)? */
    public static function qrisReady(): bool
    {
        return app(PaymentService::class)->client()->configured();
    }

    /**
     * Pilihan metode untuk sekumpulan kursus (keranjang / checkout).
     *
     * @return array{methods: array<int,string>, default: ?string, total: int, total_label: string,
     *               qris_ready: bool, message: ?string}
     */
    public static function checkoutOptions(Collection $courses): array
    {
        $paid = $courses->reject(fn(Course $c) => $c->isFree());
        $qrisReady = self::qrisReady();
        $methods = [];

        if ($paid->isEmpty()) {
            $methods[] = self::METHOD_FREE;
        } else {
            if ($paid->every(fn(Course $c) => $c->acceptsYoutube())) {
                $methods[] = self::METHOD_YOUTUBE;
            }
            if ($qrisReady && $paid->every(fn(Course $c) => $c->acceptsQris())) {
                $methods[] = self::METHOD_QRIS;
            }
        }

        $total = (int) $paid->filter(fn(Course $c) => $c->acceptsQris())->sum('price');
        $message = null;

        if ($methods === []) {
            $message = ! $qrisReady && $paid->contains(fn(Course $c) => $c->acceptsQris())
                ? 'Pembayaran QRIS belum tersedia. Coba lagi nanti atau hubungi admin.'
                : 'Kursus di keranjang memakai cara akses yang berbeda (YouTube dan QRIS). Checkout terpisah: hapus sebagian kursus dulu.';
        }

        return [
            'methods'     => $methods,
            'default'     => $methods[0] ?? null,
            'total'       => $total,
            'total_label' => Money::format($total),
            'qris_ready'  => $qrisReady,
            'message'     => $message,
        ];
    }

    /**
     * Metode final untuk checkout. $requested null = pilih otomatis (perilaku aplikasi lama:
     * YouTube bila bisa). Hasil [metode, null] atau [null, pesan galat].
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function resolveMethod(Collection $courses, ?string $requested = null): array
    {
        $options = self::checkoutOptions($courses);

        if ($options['methods'] === []) {
            return [null, $options['message']];
        }

        if (in_array(self::METHOD_FREE, $options['methods'], true)) {
            return [self::METHOD_FREE, null];
        }

        if ($requested === null || $requested === '') {
            return [$options['default'], null];
        }

        if (! in_array($requested, $options['methods'], true)) {
            return [null, $requested === self::METHOD_QRIS
                ? ($options['qris_ready'] ? 'Ada kursus yang tidak bisa dibayar dengan QRIS.' : 'Pembayaran QRIS belum tersedia.')
                : 'Ada kursus yang tidak bisa diambil dengan subscribe YouTube.'];
        }

        return [$requested, null];
    }

    /**
     * Buat order dari daftar kursus (sudah diperiksa blockReason dan resolveMethod).
     * Kursus yang dipesan dihapus dari keranjang. Nomor invoice bentrok -> diulang.
     */
    public static function createOrder(User $user, Collection $courses, ?string $method = null): Order
    {
        if ($method === null) {
            [$method] = self::resolveMethod($courses);
            $method ??= self::METHOD_YOUTUBE;
        }

        $isQris = $method === self::METHOD_QRIS;
        $total = $isQris ? (int) $courses->reject(fn(Course $c) => $c->isFree())->sum('price') : 0;
        $autoApprove = $method === self::METHOD_FREE
            || $courses->every(fn(Course $c) => $c->isFree())
            || ($isQris && $total === 0);

        if ($autoApprove) {
            $method = self::METHOD_FREE;
            $isQris = false;
        }

        return UniqueRetry::run(fn() => DB::transaction(function () use ($user, $courses, $autoApprove, $method, $isQris, $total) {
            $order = Order::create([
                'invoice_id'     => Order::generateInvoiceId(),
                'user_id'        => $user->id,
                'status'         => 'pending',
                'payment_method' => $method,
                'total'          => $isQris ? $total : 0,
            ]);

            foreach ($courses as $course) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'course_id'    => $course->id,
                    'course_title' => $course->title,
                    'price'        => $isQris && ! $course->isFree() ? (int) $course->price : 0,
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

    /** Order jadi verified dan akses semua kursusnya dibuka. Aman dipanggil berulang. */
    public static function grantAccess(Order $order, ?Collection $courses = null): void
    {
        $courseIds = $courses
            ? $courses->pluck('id')
            : OrderItem::query()->where('order_id', $order->id)->pluck('course_id');

        $order->update(['status' => 'verified', 'verified_at' => $order->verified_at ?? now()]);

        foreach ($courseIds->filter() as $courseId) {
            $enrollment = Enrollment::firstOrCreate(
                ['user_id' => $order->user_id, 'course_id' => $courseId],
                ['order_id' => $order->id, 'have_access' => true, 'enrolled_at' => now()]
            );

            if (! $enrollment->have_access) {
                $enrollment->update(['have_access' => true, 'enrolled_at' => now()]);
            }
        }
    }

    public static function canSubmitVerification(Order $order): bool
    {
        if (($order->payment_method ?: self::METHOD_YOUTUBE) !== self::METHOD_YOUTUBE) {
            return false;
        }

        if (! in_array($order->status, ['pending', 'failed'], true)) {
            return false;
        }

        $verification = $order->youtubeVerification;

        return $verification === null || $verification->status !== 'pending';
    }

    public static function canPay(Order $order): bool
    {
        return $order->payment_method === self::METHOD_QRIS && $order->status === 'pending' && (int) $order->total > 0;
    }

    public static function canCancel(Order $order): bool
    {
        return in_array($order->status, ['pending', 'failed'], true);
    }

    /**
     * QR untuk order QRIS: pakai yang masih aktif, atau buat baru.
     * @throws PaymentException
     */
    public static function startPayment(Order $order): Payment
    {
        if (! self::canPay($order)) {
            throw new PaymentException('Order ini tidak perlu dibayar dengan QRIS.');
        }

        if ($active = $order->activePayment()) {
            return $active;
        }

        $order->loadMissing(['items', 'user']);

        return app(PaymentService::class)->create([
            'user'        => $order->user,
            'line'        => 'academy',
            'purpose'     => 'course_order',
            'amount'      => (int) $order->total,
            'description' => 'Order ' . $order->invoice_id,
            'payable'     => $order,
            'items'       => $order->items->map(fn($i) => ['course_id' => (int) $i->course_id, 'title' => $i->course_title, 'price' => (int) $i->price])->values()->all(),
        ]);
    }

    /** Batalkan order (pending / failed). QR aktif ditutup. $backToCart: kursus dikembalikan ke keranjang. */
    public static function cancel(Order $order, User $user, bool $backToCart = false): void
    {
        DB::transaction(function () use ($order, $user, $backToCart) {
            $order->update(['status' => 'cancelled']);

            if ($backToCart) {
                $enrolled = self::enrolledCourseIds($user);
                $open     = self::openOrderCourseIds($user);

                foreach ($order->items()->with('course')->get() as $item) {
                    if ($item->course && self::blockReason($user, $item->course, $enrolled, $open) === null) {
                        Cart::firstOrCreate(['user_id' => $user->id, 'course_id' => $item->course_id]);
                    }
                }
            }
        });

        $service = app(PaymentService::class);
        foreach ($order->payments()->where('status', Payment::PENDING)->get() as $payment) {
            $service->cancel($payment);
        }
    }
}