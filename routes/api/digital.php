<?php

use App\Http\Controllers\Api\V1\DigitalController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
| RINOVA DIGITAL API (W7.1)
*/

Route::prefix('v1/digital')
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.digital.')
    ->group(function () {
        Route::get('products', [DigitalController::class, 'index'])->name('products.index');
        Route::get('products/{slug}', [DigitalController::class, 'show'])->where('slug', '[A-Za-z0-9_-]+')->name('products.show');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('products/{slug}/buy', [DigitalController::class, 'buy'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:10,1')->name('products.buy');
            Route::get('library', [DigitalController::class, 'library'])->name('library');
            Route::get('orders/{order}/download-url', [DigitalController::class, 'downloadUrl'])->whereNumber('order')->middleware('throttle:30,1')->name('orders.download-url');
        });
    });