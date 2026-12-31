<?php

/*
|--------------------------------------------------------------------------
| RINOVA - nilai bawaan brand dan lini usaha
|--------------------------------------------------------------------------
| Nilai di sini hanya CADANGAN. Nilai yang dipakai sebenarnya dibaca dari
| tabel settings (diubah dari superadmin) lewat App\Support\Rinova.
|
| Kunci setting yang dipakai:
|   site_name, site_tagline, site_description, site_email, site_phone,
|   site_logo, site_favicon            -> brand
|   line_{key}_enabled  ("1" / "0")    -> sakelar lini
|   line_{key}_name                    -> nama lini (opsional)
|   line_{key}_tagline                 -> tagline lini (opsional)
*/

return [

    'brand' => [
        'name'        => 'RINOVA',
        'tagline'     => 'Belajar, bayar, dan bangun aplikasi dalam satu tempat',
        'description' => 'RINOVA adalah ekosistem digital: kursus online, PPOB, jasa pembuatan aplikasi, produk digital, dan marketplace aplikasi.',
        'email'       => null,
        'phone'       => null,
        'logo'        => null,
        'favicon'     => null,
    ],

    // Urutan di sini = urutan tampil di menu dan landing page.
    'lines' => [
        'academy' => [
            'name'    => 'Rinova Academy',
            'tagline' => 'Kursus online, kelas praktik, dan sertifikat',
            'icon'    => 'fa-graduation-cap',
            'path'    => '/courses',
            'enabled' => true,
        ],
        'pay' => [
            'name'    => 'Rinova Pay',
            'tagline' => 'Pulsa, paket data, token listrik, dan tagihan',
            'icon'    => 'fa-wallet',
            'path'    => '/pay',
            'enabled' => false,
        ],
        'tech' => [
            'name'    => 'Rinova Tech',
            'tagline' => 'Jasa pembuatan aplikasi web dan mobile',
            'icon'    => 'fa-code',
            'path'    => '/tech',
            'enabled' => false,
        ],
        'digital' => [
            'name'    => 'Rinova Digital',
            'tagline' => 'Template, source code, e-book, dan aset desain',
            'icon'    => 'fa-box-open',
            'path'    => '/digital',
            'enabled' => false,
        ],
        'market' => [
            'name'    => 'Rinova Market',
            'tagline' => 'Marketplace aplikasi dan software siap pakai',
            'icon'    => 'fa-store',
            'path'    => '/market',
            'enabled' => false,
        ],
    ],

];