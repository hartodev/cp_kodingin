<?php

namespace App\Support;

/**
 * Halaman bawaan aplikasi Flutter (ditulis di kode aplikasi, bukan layout admin).
 * Harus sama dengan lib/presentation/navigation/native_routes.dart.
 *
 * Dipakai PublicationBuilder: item navigasi / tombol boleh menuju halaman ini
 * walau tidak ada layout dengan page key yang sama.
 */
final class NativePages
{
    /** Kunci tetap => keterangan. */
    public const FIXED = [
        'account'         => 'Akun Saya',
        'profile'         => 'Edit Profil',
        'edit-profile'    => 'Edit Profil',
        'change-password' => 'Ganti Password',
        'delete-account'  => 'Hapus Akun',
        'login'           => 'Masuk',
        'register'        => 'Daftar',
        'forgot-password' => 'Lupa Password',
        'courses'         => 'Daftar Kursus',
        'my-courses'      => 'Kursus Saya',
        'certificates'    => 'Sertifikat Saya',
        'cart'            => 'Keranjang',
        'wishlist'        => 'Wishlist',
        'orders'          => 'Order Saya',
        'notifications'   => 'Notifikasi',
        'blog'            => 'Blog',
        'about'           => 'Tentang Kami',
        'contact'         => 'Hubungi Kami',
        'faq'             => 'FAQ',
        'portfolio'       => 'Portofolio',
    ];

    /** Awalan berparameter: "awalan/nilai", misal course/laravel-dasar, order/12. */
    public const PARAMETRIC = ['course', 'learn', 'order', 'blog'];

    public static function exists(string $key): bool
    {
        if (isset(self::FIXED[$key])) {
            return true;
        }

        return preg_match('#^([a-z-]+)/[A-Za-z0-9_-]+$#', $key, $m) === 1
            && in_array($m[1], self::PARAMETRIC, true);
    }

    /** Teks bantuan untuk pesan galat. */
    public static function hint(): string
    {
        return 'Pakai page key layout yang ada, atau halaman bawaan: ' . implode(', ', array_keys(self::FIXED)) . '.';
    }
}