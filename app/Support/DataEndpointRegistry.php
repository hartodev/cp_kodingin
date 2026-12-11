<?php

namespace App\Support;

/**
 * Daftar endpoint data yang BENAR-BENAR tersedia di /api/v1/data/.
 * Data Source admin hanya boleh menunjuk endpoint di daftar ini. Saat menambah endpoint baru:
 * tambahkan rute di routes/api.php, method di DataController, lalu satu entri di bawah.
 *
 * Kontrak respons semua endpoint daftar: data = {items: [...], meta: {count}}.
 * Komponen stat_card membaca value_field dari items[0].
 */
final class DataEndpointRegistry
{
    /** @return array<int, array<string,mixed>> */
    public static function all(): array
    {
        $limit = fn(int $default, int $max) => [
            'name' => 'limit',
            'type' => 'integer',
            'description' => "Jumlah item (1-{$max}), bawaan {$default}.",
        ];

        return [
            [
                'key' => 'banners',
                'path' => '/api/v1/data/banners',
                'method' => 'GET',
                'auth' => false,
                'description' => 'Banner aktif, diurutkan menurut kolom order.',
                'params' => [$limit(10, 20)],
                'fields' => ['id', 'title', 'subtitle', 'image_url', 'button_text', 'button_url', 'order'],
                'suggested_for' => ['image_banner', 'data_table', 'activity_list'],
            ],
            [
                'key' => 'courses',
                'path' => '/api/v1/data/courses',
                'method' => 'GET',
                'auth' => false,
                'description' => 'Kursus berstatus active, terbaru lebih dulu.',
                'params' => [
                    $limit(10, 50),
                    ['name' => 'q', 'type' => 'string', 'description' => 'Cari pada judul (maks. 100 karakter).'],
                    ['name' => 'category', 'type' => 'string', 'description' => 'Slug kategori.'],
                ],
                'fields' => ['id', 'title', 'slug', 'thumbnail_url', 'duration', 'category', 'level', 'certificate', 'created_at'],
                'suggested_for' => ['data_table', 'activity_list', 'chart_widget'],
            ],
            [
                'key' => 'testimonials',
                'path' => '/api/v1/data/testimonials',
                'method' => 'GET',
                'auth' => false,
                'description' => 'Testimoni aktif.',
                'params' => [$limit(10, 50)],
                'fields' => ['id', 'name', 'title', 'image_url', 'review', 'rating'],
                'suggested_for' => ['data_table', 'activity_list'],
            ],
            [
                'key' => 'faqs',
                'path' => '/api/v1/data/faqs',
                'method' => 'GET',
                'auth' => false,
                'description' => 'FAQ aktif.',
                'params' => [$limit(20, 100)],
                'fields' => ['id', 'question', 'answer'],
                'suggested_for' => ['data_table', 'activity_list'],
            ],
            [
                'key' => 'my-summary',
                'path' => '/api/v1/data/my-summary',
                'method' => 'GET',
                'auth' => true,
                'description' => 'Ringkasan angka milik pengguna yang login (satu item).',
                'params' => [],
                'fields' => ['enrolled_courses', 'unread_notifications', 'total_orders', 'pending_orders'],
                'suggested_for' => ['stat_card'],
            ],
            [
                'key' => 'my-courses',
                'path' => '/api/v1/data/my-courses',
                'method' => 'GET',
                'auth' => true,
                'description' => 'Kursus yang dapat diakses pengguna yang login.',
                'params' => [$limit(20, 50)],
                'fields' => ['course_id', 'title', 'slug', 'thumbnail_url', 'duration', 'enrolled_at'],
                'suggested_for' => ['data_table', 'activity_list'],
            ],
            [
                'key' => 'notifications',
                'path' => '/api/v1/data/notifications',
                'method' => 'GET',
                'auth' => true,
                'description' => 'Notifikasi milik pengguna yang login, terbaru lebih dulu. deep_link untuk navigasi di aplikasi mobile.',
                'params' => [
                    $limit(10, 50),
                    ['name' => 'unread', 'type' => 'boolean', 'description' => 'Isi 1 untuk hanya yang belum dibaca.'],
                ],
                'fields' => ['id', 'title', 'message', 'url', 'deep_link', 'is_read', 'created_at'],
                'suggested_for' => ['activity_list', 'data_table'],
            ],
            [
                'key' => 'contact',
                'path' => '/api/v1/data/contact',
                'method' => 'POST',
                'auth' => false,
                'description' => 'Kirim pesan kontak. Isian: name, email, subject (opsional), message.',
                'params' => [],
                'fields' => ['name', 'email', 'subject', 'message'],
                'suggested_for' => ['form_block'],
            ],
            [
                'key' => 'newsletter',
                'path' => '/api/v1/data/newsletter',
                'method' => 'POST',
                'auth' => false,
                'description' => 'Berlangganan newsletter. Isian: email.',
                'params' => [],
                'fields' => ['email'],
                'suggested_for' => ['form_block'],
            ],
        ];
    }

    /** @return array<string,mixed>|null */
    public static function find(?string $endpoint, ?string $method): ?array
    {
        foreach (self::all() as $item) {
            if ($item['path'] === $endpoint && $item['method'] === $method) {
                return $item;
            }
        }

        return null;
    }

    /** @return string[] */
    public static function paths(?string $method = null): array
    {
        return array_values(array_map(
            fn($item) => $item['path'],
            array_filter(self::all(), fn($item) => $method === null || $item['method'] === $method)
        ));
    }
}