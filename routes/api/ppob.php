<?php

use App\Http\Controllers\Api\V1\DigiflazzWebhookController;
use App\Http\Controllers\Api\V1\PpobController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RINOVA PAY API (W5.2)
| /api/v1/ppob/digiflazz/webhook  - dipanggil Digiflazz (cek X-Hub-Signature)
| /api/v1/ppob/catalog, products  - publik (lini pay harus aktif)
| /api/v1/ppob/transactions       - wajib login, hanya milik sendiri
|--------------------------------------------------------------------------
*/

Route::post('v1/ppob/digiflazz/webhook', DigiflazzWebhookController::class)
    ->middleware([ForceJsonResponse::class, 'throttle:240,1'])
    ->name('api.v1.ppob.digiflazz.webhook');

Route::prefix('v1/ppob')
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.ppob.')
    ->group(function () {
        Route::get('catalog', [PpobController::class, 'catalog'])->name('catalog');
        Route::get('products', [PpobController::class, 'products'])->name('products');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('transactions', [PpobController::class, 'index'])->name('transactions.index');
            Route::post('transactions', [PpobController::class, 'store'])->middleware('throttle:10,1')->name('transactions.store');
            Route::get('transactions/{transaction}', [PpobController::class, 'show'])->whereNumber('transaction')->name('transactions.show');
        });
    });