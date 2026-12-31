<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\YoutubeVerification;
use Illuminate\Support\Facades\Storage;

/**
 * Bentuk JSON untuk API transaksi (keranjang, order, verifikasi YouTube, QRIS).
 * Field lama tetap ada (aplikasi Flutter lama tetap jalan); field baru W4.2 hanya menambah.
 */
final class ShopPresenter
{
    public const STATUS_LABELS = [
        'pending'              => 'Menunggu subscribe',
        'waiting_verification' => 'Menunggu verifikasi',
        'verified'             => 'Berhasil',
        'failed'               => 'Verifikasi ditolak',
        'cancelled'            => 'Dibatalkan',
    ];

    public static function statusLabel(Order $order): string
    {
        $status = (string) $order->status;

        if ($status === 'pending' && $order->payment_method === OrderFlow::METHOD_QRIS) {
            return 'Menunggu pembayaran';
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    /** Cara akses dan harga satu kursus. */
    public static function access(Course $course): array
    {
        return [
            'access_method'       => $course->accessMethod(),
            'access_label'        => $course->accessLabel(),
            'is_free'             => $course->isFree(),
            'price'               => $course->acceptsQris() ? (int) $course->price : 0,
            'price_label'         => $course->priceLabel(),
            'accepts_youtube'     => $course->acceptsYoutube(),
            'accepts_qris'        => $course->acceptsQris(),
        ];
    }

    /** Kursus ringkas. Relasi category dan level sebaiknya sudah dimuat. */
    public static function course(?Course $course): ?array
    {
        if ($course === null) {
            return null;
        }

        return [
            'id'                        => (int) $course->id,
            'title'                     => $course->title,
            'slug'                      => $course->slug,
            'thumbnail_url'             => MediaUrl::make($course->thumbnail),
            'duration'                  => $course->duration,
            'certificate'               => (bool) $course->certificate,
            'category'                  => $course->category?->name,
            'level'                     => $course->level?->name,
            'require_youtube_subscribe' => (bool) $course->require_youtube_subscribe,
            'is_active'                 => $course->status === 'active',
        ] + self::access($course);
    }

    /** Channel YouTube dari pengaturan admin. */
    public static function youtube(): array
    {
        return [
            'channel_name' => Setting::get('youtube_channel_name'),
            'channel_url'  => Setting::get('youtube_channel_url'),
        ];
    }

    /** Order untuk daftar. Relasi items.course (+category, level) sebaiknya sudah dimuat. */
    public static function order(Order $order): array
    {
        $status = (string) $order->status;
        $method = $order->payment_method ?: OrderFlow::METHOD_YOUTUBE;

        return [
            'id'             => (int) $order->id,
            'invoice_id'     => $order->invoice_id,
            'status'         => $status,
            'status_label'   => self::statusLabel($order),
            'payment_method' => $method,
            'payment_label'  => OrderFlow::METHOD_LABELS[$method] ?? $method,
            'total'          => (int) $order->total,
            'total_label'    => (int) $order->total > 0 ? Money::format((int) $order->total) : 'GRATIS',
            'items_count'    => $order->items->count(),
            'items'          => $order->items->map(fn($item) => [
                'id'           => (int) $item->id,
                'course_title' => $item->course_title,
                'price'        => (int) $item->price,
                'course'       => self::course($item->course),
            ])->values(),
            'admin_note'     => $order->admin_note,
            'created_at'     => $order->created_at?->toIso8601String(),
            'verified_at'    => $order->verified_at?->toIso8601String(),
        ];
    }

    /** Order lengkap: verifikasi, pembayaran, channel YouTube, aksi yang boleh dilakukan, dan petunjuk. */
    public static function orderDetail(Order $order): array
    {
        $status       = (string) $order->status;
        $verification = $order->youtubeVerification;
        $isQris       = $order->payment_method === OrderFlow::METHOD_QRIS;
        $payment      = $isQris ? $order->payments()->first() : null;

        return self::order($order) + [
            'verification' => self::verification($verification),
            'payment'      => $payment ? PaymentPresenter::make($payment, $payment->isPending()) : null,
            'youtube'      => self::youtube(),
            'actions'      => [
                'can_submit_verification' => OrderFlow::canSubmitVerification($order),
                'can_pay'                 => OrderFlow::canPay($order),
                'can_cancel'              => OrderFlow::canCancel($order),
                'can_learn'               => $status === 'verified',
            ],
            'instruction'  => match (true) {
                $isQris && $status === 'pending' => $payment && $payment->isPending() && $payment->secondsLeft() > 0
                    ? 'Scan QRIS dan bayar ' . Money::format((int) $order->total) . ' sebelum waktu habis.'
                    : 'Bayar ' . Money::format((int) $order->total) . ' dengan QRIS untuk membuka akses kursus.',
                $status === 'pending'              => 'Subscribe channel YouTube kami, lalu kirim screenshot bukti subscribe.',
                $status === 'waiting_verification' => 'Bukti sudah dikirim. Admin akan memeriksa dalam 1x24 jam.',
                $status === 'verified'             => 'Akses kursus sudah dibuka. Selamat belajar!',
                $status === 'failed'               => 'Verifikasi ditolak. Pastikan sudah subscribe, lalu kirim ulang bukti.',
                $status === 'cancelled'            => 'Order ini sudah dibatalkan.',
                default                            => null,
            },
        ];
    }

    public static function verification(?YoutubeVerification $verification): ?array
    {
        if ($verification === null) {
            return null;
        }

        return [
            'id'                   => (int) $verification->id,
            'status'               => (string) $verification->status,
            'youtube_channel_name' => $verification->youtube_channel_name,
            'youtube_channel_url'  => $verification->youtube_channel_url,
            'proof_image_url'      => self::storageUrl($verification->proof_image),
            'admin_note'           => $verification->admin_note,
            'submitted_at'         => $verification->updated_at?->toIso8601String(),
            'verified_at'          => $verification->verified_at?->toIso8601String(),
        ];
    }

    /** File di disk "public" (storage/app/public) menjadi URL /storage/... */
    public static function storageUrl(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return Storage::disk('public')->url(ltrim($path, '/'));
    }
}