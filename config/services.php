<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    | Midtrans (W4.1) - pembayaran QRIS lewat Core API.
    | Kunci HANYA di .env. Isi lewat Rinova_W4-1_midtrans.sh (server) atau .ps1 (laptop).
    | Notification URL di dashboard Midtrans: {APP_URL}/api/v1/payments/midtrans/notify
    */
    'midtrans' => [
        'server_key'     => env('MIDTRANS_SERVER_KEY'),
        'client_key'     => env('MIDTRANS_CLIENT_KEY'),
        'is_production'  => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'expiry_minutes' => (int) env('MIDTRANS_EXPIRY_MINUTES', 30),
        'qris_acquirer'  => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),
        'verify_status'  => (bool) env('MIDTRANS_VERIFY_STATUS', true),
        'timeout'        => (int) env('MIDTRANS_TIMEOUT', 20),
    ],

    /*
    | Digiflazz (W5.1) - produk PPOB Rinova Pay.
    | Kunci HANYA di .env. Production key Digiflazz mewajibkan whitelist IP server.
    | testing=true: transaksi memakai test case Digiflazz (tanpa saldo terpotong).
    */
    'digiflazz' => [
        'base_url'       => env('DIGIFLAZZ_BASE_URL', 'https://api.digiflazz.com/v1'),
        'username'       => env('DIGIFLAZZ_USERNAME'),
        'api_key'        => env('DIGIFLAZZ_API_KEY'),
        'webhook_secret' => env('DIGIFLAZZ_WEBHOOK_SECRET'),
        'testing'        => (bool) env('DIGIFLAZZ_TESTING', true),
        'timeout'        => (int) env('DIGIFLAZZ_TIMEOUT', 30),
    ],

];