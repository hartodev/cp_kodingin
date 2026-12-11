<?php

use Laravel\Sanctum\Sanctum;

return [

    /*
    | Domain yang mendapat cookie login SPA (stateful). Aplikasi Flutter memakai token Bearer,
    | jadi daftar ini hanya berpengaruh untuk SPA di browser.
    */
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        Sanctum::currentApplicationUrlWithPort()
    ))),

    'guard' => ['web'],

    /*
    | Masa berlaku token dalam menit. Bawaan 43200 menit = 30 hari.
    | Setelah lewat, API membalas 401 dan aplikasi meminta login ulang.
    | Ubah lewat .env: SANCTUM_EXPIRATION=43200  (isi 0 = tidak pernah kedaluwarsa).
    */
    'expiration' => (int) env('SANCTUM_EXPIRATION', 43200),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
        'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
    ],

];