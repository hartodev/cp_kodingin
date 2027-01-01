<?php

use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
| SALDO RINOVA API (W10.1) - semua butuh token
| Batas request cukup di grup (120/menit per user). Sengaja tanpa throttle per rute:
| middleware throttle Laravel memakai kunci yang sama per user, sehingga batas rute
| yang kecil ikut terhitung dari request lain di grup ini (muncul 429 palsu).
| Pengaman isi saldo / penarikan ada di service (QR dipakai ulang, satu penarikan terbuka).
*/

Route::prefix('v1/wallet')
    ->middleware([ForceJsonResponse::class, 'throttle:120,1', 'auth:sanctum'])
    ->name('api.v1.wallet.')
    ->group(function () {
        Route::get('/', [WalletController::class, 'show'])->name('show');
        Route::get('mutations', [WalletController::class, 'mutations'])->name('mutations');
        Route::get('topups', [WalletController::class, 'topups'])->name('topups.index');
        Route::post('topups', [WalletController::class, 'topup'])->name('topups.store');
        Route::get('withdrawals', [WalletController::class, 'withdrawals'])->name('withdrawals.index');
        Route::post('withdrawals', [WalletController::class, 'withdraw'])->name('withdrawals.store');
        Route::post('withdrawals/{withdrawal}/cancel', [WalletController::class, 'cancelWithdrawal'])->whereNumber('withdrawal')->name('withdrawals.cancel');
    });