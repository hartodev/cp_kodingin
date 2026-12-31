<?php

use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\WishlistController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TRANSAKSI API  - wajib login
| /api/v1/shop/summary, /api/v1/cart, /api/v1/wishlist, /api/v1/checkout, /api/v1/orders (+ /pay QRIS, W4.2)
| {course} dan {order} berupa id angka.
|--------------------------------------------------------------------------
*/

Route::prefix('v1')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', 'throttle:120,1'])
    ->name('api.v1.shop.')
    ->group(function () {
        Route::get('shop/summary', [CartController::class, 'summary'])->name('summary');

        // Keranjang
        Route::get('cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('cart', [CartController::class, 'store'])->middleware('throttle:30,1')->name('cart.store');
        Route::delete('cart', [CartController::class, 'clear'])->name('cart.clear');
        Route::delete('cart/{course}', [CartController::class, 'destroy'])->whereNumber('course')->name('cart.destroy');

        // Wishlist
        Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('wishlist/{course}/toggle', [WishlistController::class, 'toggle'])
            ->whereNumber('course')
            ->middleware('throttle:30,1')
            ->name('wishlist.toggle');
        Route::post('wishlist/{course}/move-to-cart', [WishlistController::class, 'moveToCart'])
            ->whereNumber('course')
            ->name('wishlist.move');
        Route::delete('wishlist/{course}', [WishlistController::class, 'destroy'])->whereNumber('course')->name('wishlist.destroy');

        // Checkout dan order
        Route::post('checkout', [OrderController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::post('orders/{order}/pay', [OrderController::class, 'pay'])
            ->whereNumber('order')
            ->middleware('throttle:10,1')
            ->name('orders.pay');
        Route::post('orders/{order}/verification', [OrderController::class, 'submitVerification'])
            ->whereNumber('order')
            ->middleware('throttle:6,1')
            ->name('orders.verification');
    });