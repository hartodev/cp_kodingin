<?php

use App\Http\Controllers\Api\V1\MarketController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
| RINOVA MARKET API (W8.1)
*/

Route::prefix('v1/market')
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.market.')
    ->group(function () {
        Route::get('products', [MarketController::class, 'index'])->name('products.index');
        Route::get('products/{slug}', [MarketController::class, 'show'])->where('slug', '[A-Za-z0-9_-]+')->name('products.show');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('products/{slug}/buy', [MarketController::class, 'buy'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:10,1')->name('products.buy');
            Route::get('purchases', [MarketController::class, 'purchases'])->name('purchases');
            Route::get('orders/{order}/download-url', [MarketController::class, 'downloadUrl'])->whereNumber('order')->middleware('throttle:30,1')->name('orders.download-url');
        });
    });