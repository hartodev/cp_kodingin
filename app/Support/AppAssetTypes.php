<?php

namespace App\Support;

final class AppAssetTypes
{
    /** Jenis file asset: label, batas ukuran (KB), dan format yang diizinkan. */
    public const TYPES = [
        'logo'         => ['label' => 'Logo',                      'max_kb' => 2048, 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
        'login_logo'   => ['label' => 'Logo Login',                'max_kb' => 2048, 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
        'splash_logo'  => ['label' => 'Logo Splash Screen',        'max_kb' => 2048, 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
        'favicon'      => ['label' => 'Favicon',                   'max_kb' => 512,  'mimes' => ['png', 'ico', 'webp']],
        'loading_logo' => ['label' => 'Logo Loading',              'max_kb' => 1024, 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
        'banner'       => ['label' => 'Banner / Gambar Pendukung', 'max_kb' => 4096, 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
        'icon'         => ['label' => 'Ikon Aplikasi',             'max_kb' => 1024, 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
    ];

    /** Slot branding: platform yang boleh, jenis asset yang cocok, dan apakah boleh lebih dari satu. */
    public const SLOTS = [
        'logo'             => ['label' => 'Logo',              'asset_type' => 'logo',         'platforms' => ['mobile', 'web'], 'multiple' => false],
        'login_logo'       => ['label' => 'Logo Login',        'asset_type' => 'login_logo',   'platforms' => ['mobile', 'web'], 'multiple' => false],
        'splash_logo'      => ['label' => 'Logo Splash',       'asset_type' => 'splash_logo',  'platforms' => ['mobile'],        'multiple' => false],
        'favicon'          => ['label' => 'Favicon',           'asset_type' => 'favicon',      'platforms' => ['web'],           'multiple' => false],
        'loading_logo'     => ['label' => 'Logo Loading',      'asset_type' => 'loading_logo', 'platforms' => ['mobile', 'web'], 'multiple' => false],
        'supporting_image' => ['label' => 'Gambar Pendukung',  'asset_type' => 'banner',       'platforms' => ['mobile', 'web'], 'multiple' => true],
        'app_icon'         => ['label' => 'Ikon Aplikasi',     'asset_type' => 'icon',         'platforms' => [],                'multiple' => false],
    ];
}
