<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Order;
use App\Models\Setting;
use App\Models\YoutubeVerification;
use Illuminate\Support\Facades\Storage;

/**
 * Bentuk JSON untuk API transaksi (keranjang, order, verifikasi YouTube).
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
        ];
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

        return [
            'id'           => (int) $order->id,
            'invoice_id'   => $order->invoice_id,
            'status'       => $status,
            'status_label' => self::STATUS_LABELS[$status] ?? $status,
            'items_count'  => $order->items->count(),
            'items'        => $order->items->map(fn($item) => [
                'id'           => (int) $item->id,
                'course_title' => $item->course_title,
                'course'       => self::course($item->course),
            ])->values(),
            'admin_note'   => $order->admin_note,
            'created_at'   => $order->created_at?->toIso8601String(),
            'verified_at'  => $order->verified_at?->toIso8601String(),
        ];
    }

    /** Order lengkap: verifikasi, channel YouTube, aksi yang boleh dilakukan, dan petunjuk. */
    public static function orderDetail(Order $order): array
    {
        $status       = (string) $order->status;
        $verification = $order->youtubeVerification;

        return self::order($order) + [
            'verification' => self::verification($verification),
            'youtube'      => self::youtube(),
            'actions'      => [
                'can_submit_verification' => OrderFlow::canSubmitVerification($order),
                'can_cancel'              => OrderFlow::canCancel($order),
                'can_learn'               => $status === 'verified',
            ],
            'instruction'  => match ($status) {
                'pending'              => 'Subscribe channel YouTube kami, lalu kirim screenshot bukti subscribe.',
                'waiting_verification' => 'Bukti sudah dikirim. Admin akan memeriksa dalam 1x24 jam.',
                'verified'             => 'Akses kursus sudah dibuka. Selamat belajar!',
                'failed'               => 'Verifikasi ditolak. Pastikan sudah subscribe, lalu kirim ulang bukti.',
                'cancelled'            => 'Order ini sudah dibatalkan.',
                default                => null,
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