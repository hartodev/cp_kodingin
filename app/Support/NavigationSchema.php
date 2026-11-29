<?php

namespace App\Support;

/**
 * Satu-satunya definisi aturan menu navigasi:
 * jenis menu, batas jumlah item, daftar ikon, dan jenis tujuan.
 */
final class NavigationSchema
{
    public const MENUS = [
        'bottom_nav'  => ['label' => 'Bottom Navigation', 'platform' => 'mobile', 'min_items' => 2, 'max_items' => 5,  'max_depth' => 1, 'icon_required' => true],
        'drawer'      => ['label' => 'Drawer',            'platform' => 'mobile', 'min_items' => 1, 'max_items' => 30, 'max_depth' => 2, 'icon_required' => false],
        'sidebar'     => ['label' => 'Sidebar',           'platform' => 'web',    'min_items' => 1, 'max_items' => 30, 'max_depth' => 2, 'icon_required' => false],
        'header_menu' => ['label' => 'Header Menu',       'platform' => 'web',    'min_items' => 1, 'max_items' => 10, 'max_depth' => 2, 'icon_required' => false],
    ];

    /** Kunci ikon (dipetakan ke ikon bawaan di Flutter dan Web). */
    public const ICONS = [
        'home' => 'Beranda',
        'dashboard' => 'Dashboard',
        'search' => 'Cari',
        'user' => 'Pengguna',
        'users' => 'Banyak Pengguna',
        'settings' => 'Pengaturan',
        'book' => 'Buku',
        'bell' => 'Notifikasi',
        'cart' => 'Keranjang',
        'heart' => 'Favorit',
        'chart' => 'Grafik',
        'list' => 'Daftar',
        'grid' => 'Grid',
        'calendar' => 'Kalender',
        'file' => 'Dokumen',
        'mail' => 'Email',
        'info' => 'Info',
        'help' => 'Bantuan',
        'star' => 'Bintang',
        'menu' => 'Menu',
        'logout' => 'Keluar',
        'bookmark' => 'Penanda',
        'message' => 'Pesan',
        'video' => 'Video',
        'award' => 'Penghargaan',
    ];

    public const TARGET_TYPES = [
        'page' => 'Halaman (page key)',
        'url'  => 'Tautan https',
        'none' => 'Grup (hanya sub-menu)',
    ];

    public const PAGE_KEY_REGEX = '/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/';
    public const ID_REGEX       = '/^[a-z0-9_]{3,40}$/';

    /** Item awal (baris datar) untuk menu yang baru dibuat. */
    public static function defaultRows(string $menuKey): array
    {
        $rows = [
            ['id' => '', 'label' => 'Beranda', 'icon' => 'home', 'type' => 'page', 'value' => 'home',    'visible' => true, 'level' => 0],
            ['id' => '', 'label' => 'Profil',  'icon' => 'user', 'type' => 'page', 'value' => 'profile', 'visible' => true, 'level' => 0],
        ];

        return self::MENUS[$menuKey]['min_items'] >= 2 ? $rows : [$rows[0]];
    }
}
