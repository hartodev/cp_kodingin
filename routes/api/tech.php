<?php

use App\Http\Controllers\Api\V1\TechController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RINOVA TECH API (W6.2) - wajib login, hanya milik sendiri
|--------------------------------------------------------------------------
*/

Route::prefix('v1/tech')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', 'throttle:120,1'])
    ->name('api.v1.tech.')
    ->group(function () {
        Route::get('projects', [TechController::class, 'index'])->name('projects.index');
        Route::get('projects/{project}', [TechController::class, 'show'])->whereNumber('project')->name('projects.show');
        Route::post('invoices/{invoice}/pay', [TechController::class, 'pay'])->whereNumber('invoice')->middleware('throttle:10,1')->name('invoices.pay');
    });