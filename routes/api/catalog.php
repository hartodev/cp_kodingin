<?php

use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| KATALOG API  - publik, tanpa login (token opsional untuk status "viewer")
| /api/v1/catalog/...
|--------------------------------------------------------------------------
*/

Route::prefix('v1/catalog')
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.catalog.')
    ->group(function () {
        Route::get('filters', [CatalogController::class, 'filters'])->name('filters');
        Route::get('courses', [CatalogController::class, 'courses'])->name('courses.index');
        Route::get('courses/{slug}', [CatalogController::class, 'show'])
            ->where('slug', '[A-Za-z0-9_-]+')
            ->name('courses.show');
        Route::get('courses/{slug}/reviews', [CatalogController::class, 'reviews'])
            ->where('slug', '[A-Za-z0-9_-]+')
            ->name('courses.reviews');
    });