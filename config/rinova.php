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

    /*
    | Penomoran dokumen otomatis (App\Support\DocumentNumber).
    | Token format: {Y} tahun, {y} tahun 2 digit, {m} bulan, {d} tanggal,
    |               {seq:N} nomor urut N digit.
    | reset: monthly | daily | yearly | never  (dihitung dalam waktu WIB)
    | Tipe yang tidak terdaftar memakai format "TIPE/{Y}/{m}/{seq:4}" bulanan.
    */
    'documents' => [
        'INV'  => ['format' => 'INV/{Y}/{m}/{seq:4}',  'reset' => 'monthly', 'label' => 'Invoice'],
        'PAY'  => ['format' => 'PAY/{Y}{m}{d}/{seq:5}', 'reset' => 'daily',   'label' => 'Pembayaran'],
        'ORD'  => ['format' => 'ORD/{Y}/{m}/{seq:4}',  'reset' => 'monthly', 'label' => 'Order'],
        'QUO'  => ['format' => 'QUO/{Y}/{m}/{seq:4}',  'reset' => 'monthly', 'label' => 'Penawaran'],
        'PPOB' => ['format' => 'PPOB/{Y}{m}{d}/{seq:5}', 'reset' => 'daily',  'label' => 'Transaksi PPOB'],
        'WD'   => ['format' => 'WD/{Y}/{m}/{seq:4}',   'reset' => 'monthly', 'label' => 'Penarikan dana'],
        'REF'  => ['format' => 'REF/{Y}/{m}/{seq:4}',  'reset' => 'monthly', 'label' => 'Refund'],
    ],

];