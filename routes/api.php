<?php

use App\Http\Controllers\Api\V1\Admin as AdminApi;
use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DataController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Middleware\EnsureApiAdmin;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes  (semua diawali /api oleh RouteServiceProvider)
|--------------------------------------------------------------------------
| Format respons seragam: {status, message, data}.
| Jika file ini sebelumnya memuat route lain milik Anda, letakkan di bagian paling bawah.
*/

// Bawaan Laravel
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ============================================================
// 1. PUBLIC CONFIG API  - dibaca Flutter dan Web (tanpa login)
//    /api/v1/app/{appKey}/{platform}/...
// ============================================================

Route::prefix('v1/app/{appKey}/{platform}')
    ->where(['appKey' => '[a-z0-9][a-z0-9_-]*', 'platform' => 'mobile|web'])
    ->middleware([ForceJsonResponse::class, 'throttle:120,1'])
    ->name('api.v1.app.')
    ->group(function () {
        Route::get('version', [AppConfigController::class, 'version'])->name('version');
        Route::get('config', [AppConfigController::class, 'config'])->name('config');
        Route::get('branding', [AppConfigController::class, 'branding'])->name('branding');
        Route::get('theme', [AppConfigController::class, 'theme'])->name('theme');
        Route::get('navigation', [AppConfigController::class, 'navigation'])->name('navigation');
        Route::get('layouts/{page}', [AppConfigController::class, 'layout'])
            ->where('page', '[a-z0-9][a-z0-9_-]*')
            ->name('layouts.show');
    });

// ============================================================
// 2. AUTH API  - akun berbasis token (Sanctum)
//    /api/v1/auth/...
// ============================================================

Route::prefix('v1/auth')
    ->middleware(ForceJsonResponse::class)
    ->name('api.v1.auth.')
    ->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

        // Dibatasi ketat: 5 kali per menit per IP
        Route::middleware('throttle:5,1')->group(function () {
            Route::post('register', [AuthController::class, 'register'])->name('register');
            Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
            Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');
        });

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
        });
    });

// ============================================================
// 2b. PROFIL API  - milik pengguna yang login
//     /api/v1/me/...
// ============================================================

Route::prefix('v1/me')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', 'throttle:60,1'])
    ->name('api.v1.me.')
    ->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('password', [ProfileController::class, 'password'])->name('password');
        Route::post('avatar', [ProfileController::class, 'uploadAvatar'])->middleware('throttle:10,1')->name('avatar.upload');
        Route::delete('avatar', [ProfileController::class, 'deleteAvatar'])->name('avatar.delete');
        Route::delete('/', [ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('destroy');
    });

// ============================================================
// 3. DATA API  - sumber data komponen (Data Source)
//    /api/v1/data/...   Daftar lengkap: App\Support\DataEndpointRegistry
// ============================================================

Route::prefix('v1/data')
    ->middleware(ForceJsonResponse::class)
    ->name('api.v1.data.')
    ->group(function () {
    // Publik
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('banners', [DataController::class, 'banners'])->name('banners');
        Route::get('courses', [DataController::class, 'courses'])->name('courses');
        Route::get('testimonials', [DataController::class, 'testimonials'])->name('testimonials');
        Route::get('faqs', [DataController::class, 'faqs'])->name('faqs');
    });

    // Kirim data (dibatasi ketat)
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('contact', [DataController::class, 'contact'])->name('contact');
        Route::post('newsletter', [DataController::class, 'newsletter'])->name('newsletter');
    });

    // Wajib login
    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
            Route::get('my-summary', [DataController::class, 'mySummary'])->name('my-summary');
            Route::get('my-courses', [DataController::class, 'myCourses'])->name('my-courses');
            Route::get('notifications', [DataController::class, 'notifications'])->name('notifications');
        });
    });

// ============================================================
// 4. ADMIN API  - mengelola seluruh konfigurasi (token admin)
//    /api/v1/admin/...
//    409 = konflik atau keadaan tidak mengizinkan (lock kedaluwarsa, draft sudah ada, dsb.)
//    422 = data tidak valid, atau konfigurasi belum layak dipublikasikan
// ============================================================

Route::prefix('v1/admin')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', EnsureApiAdmin::class, 'throttle:120,1'])
    ->name('api.v1.admin.')
    ->group(function () {

    // -- Katalog acuan (hanya baca) --------------------
    Route::get('catalog/meta', [AdminApi\CatalogController::class, 'meta'])->name('catalog.meta');
    Route::get('catalog/components', [AdminApi\CatalogController::class, 'components'])->name('catalog.components');
    Route::get('catalog/components/{key}', [AdminApi\CatalogController::class, 'component'])
        ->where('key', '[a-z0-9_]+')->name('catalog.component');
    Route::get('catalog/data-endpoints', [AdminApi\CatalogController::class, 'dataEndpoints'])->name('catalog.data-endpoints');

    // -- Aplikasi --------------------
    Route::get('applications', [AdminApi\ApplicationController::class, 'index'])->name('applications.index');
    Route::post('applications', [AdminApi\ApplicationController::class, 'store'])->name('applications.store');

    Route::prefix('applications/{application}')
        ->name('applications.')
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [AdminApi\ApplicationController::class, 'show'])->name('show');
            Route::put('/', [AdminApi\ApplicationController::class, 'update'])->name('update');
            Route::delete('/', [AdminApi\ApplicationController::class, 'destroy'])->name('destroy');

            // Asset dan branding
            Route::get('assets', [AdminApi\AssetController::class, 'index'])->name('assets.index');
            Route::post('assets', [AdminApi\AssetController::class, 'store'])->name('assets.store');
            Route::delete('assets/{asset}', [AdminApi\AssetController::class, 'destroy'])->name('assets.destroy');
            Route::post('branding', [AdminApi\AssetController::class, 'assignBranding'])->name('branding.assign');
            Route::delete('branding/{branding}', [AdminApi\AssetController::class, 'removeBranding'])->name('branding.remove');
            Route::delete('icon', [AdminApi\AssetController::class, 'clearIcon'])->name('icon.clear');

            // Tema
            Route::get('themes', [AdminApi\ThemeController::class, 'index'])->name('themes.index');
            Route::post('themes', [AdminApi\ThemeController::class, 'store'])->name('themes.store');
            Route::get('themes/{theme}', [AdminApi\ThemeController::class, 'show'])->name('themes.show');
            Route::put('themes/{theme}', [AdminApi\ThemeController::class, 'update'])->name('themes.update');
            Route::delete('themes/{theme}', [AdminApi\ThemeController::class, 'destroy'])->name('themes.destroy');
            Route::post('themes/{theme}/freeze', [AdminApi\ThemeController::class, 'freeze'])->name('themes.freeze');
            Route::post('themes/{theme}/discard', [AdminApi\ThemeController::class, 'discard'])->name('themes.discard');
            Route::post('themes/{theme}/default', [AdminApi\ThemeController::class, 'makeDefault'])->name('themes.default');
            Route::post('themes/{theme}/versions/{version}/restore', [AdminApi\ThemeController::class, 'restore'])->name('themes.restore');

            // Navigasi  (nama parameter {navigationMenu} wajib persis begini untuk scopeBindings)
            Route::get('navigation', [AdminApi\NavigationController::class, 'index'])->name('navigation.index');
            Route::post('navigation', [AdminApi\NavigationController::class, 'store'])->name('navigation.store');
            Route::get('navigation/{navigationMenu}', [AdminApi\NavigationController::class, 'show'])->name('navigation.show');
            Route::put('navigation/{navigationMenu}', [AdminApi\NavigationController::class, 'update'])->name('navigation.update');
            Route::delete('navigation/{navigationMenu}', [AdminApi\NavigationController::class, 'destroy'])->name('navigation.destroy');

            // Data Source  (nama parameter {dataSource} wajib persis begini)
            Route::get('data-sources', [AdminApi\DataSourceController::class, 'index'])->name('data-sources.index');
            Route::post('data-sources', [AdminApi\DataSourceController::class, 'store'])->name('data-sources.store');
            Route::get('data-sources/{dataSource}', [AdminApi\DataSourceController::class, 'show'])->name('data-sources.show');
            Route::put('data-sources/{dataSource}', [AdminApi\DataSourceController::class, 'update'])->name('data-sources.update');
            Route::delete('data-sources/{dataSource}', [AdminApi\DataSourceController::class, 'destroy'])->name('data-sources.destroy');

            // Template: rute ber-scoped hanya menemukan template MILIK aplikasi ini.
            Route::get('templates', [AdminApi\TemplateController::class, 'index'])->name('templates.index');
            Route::post('templates', [AdminApi\TemplateController::class, 'store'])->name('templates.store');
            Route::put('templates/{template}', [AdminApi\TemplateController::class, 'update'])->name('templates.update');
            Route::delete('templates/{template}', [AdminApi\TemplateController::class, 'destroy'])->name('templates.destroy');
            Route::post('templates/{template}/toggle', [AdminApi\TemplateController::class, 'toggle'])->name('templates.toggle');
            Route::post('templates/{template}/freeze', [AdminApi\TemplateController::class, 'freeze'])->name('templates.freeze');
            Route::post('templates/{template}/discard', [AdminApi\TemplateController::class, 'discard'])->name('templates.discard');
            Route::post('templates/{template}/versions/{version}/restore', [AdminApi\TemplateController::class, 'restore'])->name('templates.restore');

            // Template: rute yang boleh menyentuh template sistem (akses diperiksa di controller)
            Route::get('templates/{template}', [AdminApi\TemplateController::class, 'show'])->withoutScopedBindings()->name('templates.show');
            Route::post('templates/{template}/duplicate', [AdminApi\TemplateController::class, 'duplicate'])->withoutScopedBindings()->name('templates.duplicate');
            Route::post('templates/{template}/use', [AdminApi\TemplateController::class, 'activate'])->withoutScopedBindings()->name('templates.use');

            // Layout  ("sources" harus didaftarkan sebelum {layout})
            Route::get('layouts/sources', [AdminApi\LayoutController::class, 'sources'])->name('layouts.sources');
            Route::get('layouts', [AdminApi\LayoutController::class, 'index'])->name('layouts.index');
            Route::post('layouts', [AdminApi\LayoutController::class, 'store'])->name('layouts.store');
            Route::get('layouts/{layout}', [AdminApi\LayoutController::class, 'show'])->name('layouts.show');
            Route::post('layouts/{layout}/save', [AdminApi\LayoutController::class, 'save'])->name('layouts.save');
            Route::post('layouts/{layout}/duplicate', [AdminApi\LayoutController::class, 'duplicate'])->name('layouts.duplicate');
            Route::post('layouts/{layout}/toggle', [AdminApi\LayoutController::class, 'toggle'])->name('layouts.toggle');
            Route::post('layouts/{layout}/freeze', [AdminApi\LayoutController::class, 'freeze'])->name('layouts.freeze');
            Route::post('layouts/{layout}/discard', [AdminApi\LayoutController::class, 'discard'])->name('layouts.discard');
            Route::post('layouts/{layout}/versions/{version}/restore', [AdminApi\LayoutController::class, 'restore'])->name('layouts.restore');
            Route::delete('layouts/{layout}', [AdminApi\LayoutController::class, 'destroy'])->name('layouts.destroy');

            // Publikasi  ({platform} hanya mobile atau web; {publication} wajib persis begini)
            Route::get('publications', [AdminApi\PublicationController::class, 'index'])->name('publications.index');
                Route::get('publications/{platform}/preview', [AdminApi\PublicationController::class, 'preview'])
                    ->where('platform', 'mobile|web')->name('publications.preview');
                Route::post('publications/{platform}/publish', [AdminApi\PublicationController::class, 'publish'])
                    ->where('platform', 'mobile|web')->name('publications.publish');
                Route::get('publications/{publication}', [AdminApi\PublicationController::class, 'show'])->name('publications.show');
                Route::post('publications/{publication}/rollback', [AdminApi\PublicationController::class, 'rollback'])->name('publications.rollback');
            });
    });

// ============================================================
// 5. MODUL LAIN  - satu file per modul di folder routes/api/
//    (catalog.php, learning.php, transaction.php, ...)
//    File baru di folder itu otomatis terdaftar.
// ============================================================

foreach (glob(__DIR__ . '/api/*.php') ?: [] as $routeFile) {
    require $routeFile;
}