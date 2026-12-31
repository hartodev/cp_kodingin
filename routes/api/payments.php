<?php

use App\Http\Controllers\Api\V1\MidtransNotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PEMBAYARAN API (W4.1)
| /api/v1/payments/midtrans/notify  - publik, dipanggil server Midtrans (tanpa CSRF, cek signature)
| /api/v1/payments/...              - wajib login, hanya milik sendiri
|--------------------------------------------------------------------------
*/

Route::post('v1/payments/midtrans/notify', MidtransNotificationController::class)
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.payments.midtrans.notify');

Route::prefix('v1/payments')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', 'throttle:120,1'])
    ->name('api.v1.payments.')
    ->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('{payment}', [PaymentController::class, 'show'])->whereNumber('payment')->name('show');
        Route::post('{payment}/check', [PaymentController::class, 'check'])
            ->whereNumber('payment')
            ->middleware('throttle:12,1')
            ->name('check');
    });