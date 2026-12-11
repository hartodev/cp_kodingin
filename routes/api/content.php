<?php

use App\Http\Controllers\Api\V1\BlogController;
use App\Http\Controllers\Api\V1\CertificateFileController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| KONTEN API
| Publik : /api/v1/site, faqs, testimonials, portfolios, contact, blog (baca)
| Login  : /api/v1/notifications, ulasan kursus, komentar blog
| Signed : /api/v1/certificates/{id}/pdf (tanpa token, URL bertanda tangan)
|--------------------------------------------------------------------------
*/

// ---------- Publik (token opsional) ----------
Route::prefix('v1')
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.content.')
    ->group(function () {
        Route::get('site', [SiteController::class, 'site'])->name('site');
        Route::get('faqs', [SiteController::class, 'faqs'])->name('faqs');
        Route::get('testimonials', [SiteController::class, 'testimonials'])->name('testimonials');
        Route::get('portfolios', [SiteController::class, 'portfolios'])->name('portfolios');
        Route::post('contact', [SiteController::class, 'contact'])->middleware('throttle:5,1')->name('contact');

        Route::get('blog/categories', [BlogController::class, 'categories'])->name('blog.categories');
        Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
        Route::get('blog/{slug}', [BlogController::class, 'show'])->where('slug', '[A-Za-z0-9_-]+')->name('blog.show');
        Route::get('blog/{slug}/comments', [BlogController::class, 'comments'])
            ->where('slug', '[A-Za-z0-9_-]+')
            ->name('blog.comments.index');
    });

// ---------- Wajib login ----------
Route::prefix('v1')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', 'throttle:120,1'])
    ->name('api.v1.content.')
    ->group(function () {
        // Komentar blog
        Route::post('blog/{slug}/comments', [BlogController::class, 'storeComment'])
            ->where('slug', '[A-Za-z0-9_-]+')
            ->middleware('throttle:10,1')
            ->name('blog.comments.store');
        Route::delete('blog/comments/{comment}', [BlogController::class, 'destroyComment'])
            ->whereNumber('comment')
            ->name('blog.comments.destroy');

        // Ulasan kursus
        Route::put('courses/{course}/review', [ReviewController::class, 'upsert'])
            ->where('course', '[A-Za-z0-9_-]+')
            ->middleware('throttle:10,1')
            ->name('reviews.upsert');
        Route::delete('courses/{course}/review', [ReviewController::class, 'destroy'])
            ->where('course', '[A-Za-z0-9_-]+')
            ->name('reviews.destroy');

        // Notifikasi
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/unread-count', [NotificationController::class, 'count'])->name('notifications.count');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::delete('notifications/read', [NotificationController::class, 'destroyRead'])->name('notifications.destroy-read');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])
            ->whereNumber('notification')
            ->name('notifications.read');
        Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])
            ->whereNumber('notification')
            ->name('notifications.destroy');
    });

// ---------- Unduhan PDF sertifikat (URL bertanda tangan, berlaku 30 menit) ----------
Route::get('v1/certificates/{certificate}/pdf', [CertificateFileController::class, 'show'])
    ->whereNumber('certificate')
    ->middleware(['signed:relative', 'throttle:30,1'])
    ->name('certificates.pdf');