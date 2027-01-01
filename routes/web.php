<?php

use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;


// ============================================================
// FRONTEND - PUBLIC (tidak perlu login)
// ============================================================

Route::get('/', [\App\Http\Controllers\Frontend\HomeController::class, 'index'])->name('home');

// Kursus
Route::get('/courses', [\App\Http\Controllers\Frontend\CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{slug}', [\App\Http\Controllers\Frontend\CourseController::class, 'show'])->name('courses.show');

// Blog / Panduan
Route::get('/blog', [\App\Http\Controllers\Frontend\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\Frontend\BlogController::class, 'show'])->name('blog.show');

// Portfolio
Route::get('/portfolio', [\App\Http\Controllers\Frontend\PortfolioController::class, 'index'])->name('portfolio.index');

// Contact
Route::get('/contact', [\App\Http\Controllers\Frontend\ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [\App\Http\Controllers\Frontend\ContactController::class, 'store'])->name('contact.store');

// Newsletter
Route::post('/newsletter/subscribe', [\App\Http\Controllers\Frontend\NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');

// Halaman legal (W3.1) - juga dipakai untuk Play Store (privasi dan hapus akun)
Route::get('/syarat', [\App\Http\Controllers\Frontend\LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privasi', [\App\Http\Controllers\Frontend\LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/hapus-akun', [\App\Http\Controllers\Frontend\LegalController::class, 'deleteAccount'])->name('legal.delete-account');

// Rinova Pay (W5.2): pintu masuk publik -> halaman beli di dashboard (login).
Route::get('/pay', [\App\Http\Controllers\User\PpobController::class, 'home'])->name('pay.home');

// Rinova Market (W8.1): katalog publik + link unduh sementara (bertanda tangan).
Route::get('/market', [\App\Http\Controllers\Frontend\MarketController::class, 'index'])->name('market.index');
Route::get('/market/download/{order}', [\App\Http\Controllers\Frontend\MarketController::class, 'signedDownload'])->whereNumber('order')->middleware(['signed', 'throttle:20,1'])->name('market.download.signed');
Route::get('/market/{product}', [\App\Http\Controllers\Frontend\MarketController::class, 'show'])->name('market.show');

// Rinova Digital (W7.1): katalog publik + link unduh sementara (bertanda tangan).
Route::get('/digital', [\App\Http\Controllers\Frontend\DigitalController::class, 'index'])->name('digital.index');
Route::get('/digital/download/{order}', \App\Http\Controllers\Frontend\DigitalDownloadController::class)
    ->whereNumber('order')->middleware(['signed', 'throttle:20,1'])->name('digital.download.signed');
Route::get('/digital/{product}', [\App\Http\Controllers\Frontend\DigitalController::class, 'show'])->name('digital.show');

// Rinova Tech (W6.1): layanan + konsultasi, dan penawaran untuk klien (link rahasia).
Route::get('/tech', [\App\Http\Controllers\Frontend\TechController::class, 'index'])->name('tech.index');
Route::post('/tech', [\App\Http\Controllers\Frontend\TechController::class, 'store'])->middleware('throttle:5,1')->name('tech.store');
Route::get('/tech/quotation/{token}', [\App\Http\Controllers\Frontend\TechController::class, 'quotation'])->middleware('throttle:60,1')->name('tech.quotation');
Route::post('/tech/quotation/{token}/accept', [\App\Http\Controllers\Frontend\TechController::class, 'accept'])->middleware('throttle:10,1')->name('tech.quotation.accept');
Route::post('/tech/quotation/{token}/reject', [\App\Http\Controllers\Frontend\TechController::class, 'reject'])->middleware('throttle:10,1')->name('tech.quotation.reject');
Route::redirect('/terms', '/syarat', 301);
Route::redirect('/privacy', '/privasi', 301);
Route::redirect('/privacy-policy', '/privasi', 301);

// ============================================================
// FRONTEND AUTH - USER (guest only)
// ============================================================

Route::middleware('guest')->prefix('auth')->name('auth.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'index'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'index'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'index'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'index'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'store'])->name('password.update');
});

// ============================================================
// FRONTEND - USER DASHBOARD (harus login, role: user)
// ============================================================

Route::middleware(['auth', 'role:user'])
    ->prefix('dashboard')
    ->name('user.')
    ->group(function () {

    Route::post('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'destroy'])->name('logout');

    // Dashboard utama
    Route::get('/', [\App\Http\Controllers\User\DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [\App\Http\Controllers\User\ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [\App\Http\Controllers\User\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [\App\Http\Controllers\User\ProfileController::class, 'updatePassword'])->name('profile.password');

    // My Courses
    Route::get('/my-courses', [\App\Http\Controllers\User\EnrollmentController::class, 'index'])->name('my-courses');

    // Wishlist
    Route::get('/wishlist', [\App\Http\Controllers\User\WishlistController::class, 'index'])->name('wishlist');
    Route::post('/wishlist/toggle/{course}', [\App\Http\Controllers\User\WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // Cart
    Route::get('/cart', [\App\Http\Controllers\User\CartController::class, 'index'])->name('cart');
    Route::post('/cart/add/{course}', [\App\Http\Controllers\User\CartController::class, 'store'])->name('cart.store');
    Route::delete('/cart/{cart}', [\App\Http\Controllers\User\CartController::class, 'destroy'])->name('cart.destroy');

    // Checkout
    Route::post('/checkout', [\App\Http\Controllers\User\CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/{order}', [\App\Http\Controllers\User\CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{order}/pay', [\App\Http\Controllers\User\CheckoutController::class, 'pay'])->middleware('throttle:10,1')->name('checkout.pay');
    Route::post('/checkout/{order}/cancel', [\App\Http\Controllers\User\CheckoutController::class, 'cancel'])->name('checkout.cancel');

    // Verifikasi YouTube
    Route::post('/verification/{order}/submit', [\App\Http\Controllers\User\YoutubeVerificationController::class, 'submit'])->name('verification.submit');
    Route::get('/verification/{order}/status', [\App\Http\Controllers\User\YoutubeVerificationController::class, 'status'])->name('verification.status');

    // Rinova Market (W8.1): pembeli dan seller
    Route::get('/market/purchases', [\App\Http\Controllers\User\MarketController::class, 'purchases'])->name('market.purchases');
    Route::get('/market/orders/{order}/download', [\App\Http\Controllers\User\MarketController::class, 'download'])->whereNumber('order')->middleware('throttle:20,1')->name('market.download');
    Route::get('/market/seller', [\App\Http\Controllers\User\MarketSellerController::class, 'index'])->name('market.seller');
    Route::post('/market/seller', [\App\Http\Controllers\User\MarketSellerController::class, 'apply'])->middleware('throttle:5,1')->name('market.seller.apply');
    Route::get('/market/seller/products/create', [\App\Http\Controllers\User\MarketSellerController::class, 'create'])->name('market.seller.products.create');
    Route::post('/market/seller/products', [\App\Http\Controllers\User\MarketSellerController::class, 'store'])->name('market.seller.products.store');
    Route::get('/market/seller/products/{product}/edit', [\App\Http\Controllers\User\MarketSellerController::class, 'edit'])->name('market.seller.products.edit');
    Route::put('/market/seller/products/{product}', [\App\Http\Controllers\User\MarketSellerController::class, 'update'])->name('market.seller.products.update');
    Route::post('/market/seller/products/{product}/archive', [\App\Http\Controllers\User\MarketSellerController::class, 'archive'])->name('market.seller.products.archive');
    // Saldo (W10.1)
    Route::get('/saldo', [\App\Http\Controllers\User\WalletController::class, 'index'])->name('wallet.index');
    Route::post('/saldo/topup', [\App\Http\Controllers\User\WalletController::class, 'topup'])->middleware('throttle:10,1')->name('wallet.topup');
    Route::post('/saldo/withdrawals', [\App\Http\Controllers\User\WalletController::class, 'withdraw'])->middleware('throttle:5,1')->name('wallet.withdraw');
    Route::post('/saldo/withdrawals/{withdrawal}/cancel', [\App\Http\Controllers\User\WalletController::class, 'cancelWithdrawal'])->whereNumber('withdrawal')->name('wallet.withdrawals.cancel');

    Route::post('/market/seller/withdrawals', [\App\Http\Controllers\User\MarketWithdrawalController::class, 'store'])->middleware('throttle:5,1')->name('market.withdrawals.store');
    Route::post('/market/seller/withdrawals/{withdrawal}/cancel', [\App\Http\Controllers\User\MarketWithdrawalController::class, 'cancel'])->whereNumber('withdrawal')->name('market.withdrawals.cancel');
    Route::post('/market/{product}/buy', [\App\Http\Controllers\User\MarketController::class, 'buy'])->middleware('throttle:10,1')->name('market.buy');

    // Rinova Digital (W7.1)
    Route::get('/digital', [\App\Http\Controllers\User\DigitalController::class, 'index'])->name('digital.index');
    Route::post('/digital/{product}/buy', [\App\Http\Controllers\User\DigitalController::class, 'buy'])->middleware('throttle:10,1')->name('digital.buy');
    Route::get('/digital/orders/{order}/download', [\App\Http\Controllers\User\DigitalController::class, 'download'])->whereNumber('order')->middleware('throttle:20,1')->name('digital.download');

    // Rinova Tech untuk klien (W6.2)
    Route::get('/tech', [\App\Http\Controllers\User\TechController::class, 'index'])->name('tech.index');
    Route::get('/tech/projects/{project}', [\App\Http\Controllers\User\TechController::class, 'project'])->whereNumber('project')->name('tech.project');
    Route::get('/tech/invoices/{invoice}', [\App\Http\Controllers\User\TechController::class, 'invoice'])->whereNumber('invoice')->name('tech.invoice');
    Route::post('/tech/invoices/{invoice}/pay', [\App\Http\Controllers\User\TechController::class, 'pay'])->whereNumber('invoice')->middleware('throttle:10,1')->name('tech.invoice.pay');

    // Rinova Pay (W5.2)
    Route::get('/pay', [\App\Http\Controllers\User\PpobController::class, 'index'])->name('pay.index');
    Route::post('/pay', [\App\Http\Controllers\User\PpobController::class, 'store'])->middleware('throttle:10,1')->name('pay.store');
    Route::get('/pay/transactions', [\App\Http\Controllers\User\PpobController::class, 'transactions'])->name('pay.transactions');
    Route::get('/pay/transactions/{transaction}', [\App\Http\Controllers\User\PpobController::class, 'show'])->whereNumber('transaction')->name('pay.show');
    Route::get('/pay/transactions/{transaction}/status', [\App\Http\Controllers\User\PpobController::class, 'status'])->whereNumber('transaction')->middleware('throttle:30,1')->name('pay.status');

    // Pembayaran QRIS (W4.1)
    Route::get('/payments', [\App\Http\Controllers\User\PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [\App\Http\Controllers\User\PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
    Route::get('/payments/{payment}/status', [\App\Http\Controllers\User\PaymentController::class, 'status'])->whereNumber('payment')->middleware('throttle:30,1')->name('payments.status');

    // Notifikasi
    Route::get('/notifications', [\App\Http\Controllers\User\NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\User\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\User\NotificationController::class, 'readAll'])->name('notifications.readAll');

    // Sertifikat
    Route::get('/certificates', [\App\Http\Controllers\User\CertificateController::class, 'index'])->name('certificates');

    // Halaman Belajar (harus enroll)
    Route::middleware('enrolled')->group(function () {
        Route::get('/learn/{course}/certificate', [\App\Http\Controllers\User\CertificateController::class, 'show'])->name('learn.certificate');
        Route::get('/learn/{course}/certificate/download', [\App\Http\Controllers\User\CertificateController::class, 'download'])->name('learn.certificate.download');
        Route::get('/learn/{course}', [\App\Http\Controllers\User\LearnController::class, 'index'])->name('learn');
        Route::get('/learn/{course}/{lesson}', [\App\Http\Controllers\User\LearnController::class, 'show'])->name('learn.show');
        Route::post('/learn/{course}/{lesson}/progress', [\App\Http\Controllers\User\LearnController::class, 'updateProgress'])->name('learn.progress');
    });

    // Review kursus
    Route::post('/courses/{course}/review', [\App\Http\Controllers\User\ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/courses/{course}/review', [\App\Http\Controllers\User\ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/courses/{course}/review', [\App\Http\Controllers\User\ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Diskusi kursus
    Route::post('/courses/{course}/discussions', [\App\Http\Controllers\User\DiscussionController::class, 'store'])->name('discussions.store');
    Route::delete('/discussions/{thread}', [\App\Http\Controllers\User\DiscussionController::class, 'destroy'])->name('discussions.destroy');
    Route::post('/discussions/{thread}/replies', [\App\Http\Controllers\User\DiscussionReplyController::class, 'store'])->name('discussions.replies.store');
    Route::post('/discussions/replies/{reply}/answer', [\App\Http\Controllers\User\DiscussionReplyController::class, 'markAnswer'])->name('discussions.replies.answer');
    Route::delete('/discussions/replies/{reply}', [\App\Http\Controllers\User\DiscussionReplyController::class, 'destroy'])->name('discussions.replies.destroy');

        // Komentar blog
        Route::post('/blog/{blog}/comments', [\App\Http\Controllers\User\BlogCommentController::class, 'store'])->name('blog.comments.store');
        Route::delete('/blog/comments/{comment}', [\App\Http\Controllers\User\BlogCommentController::class, 'destroy'])->name('blog.comments.destroy');
    });

// ============================================================
// BACKEND ADMIN - prefix /admin (terpisah dari frontend)
// ============================================================

Route::prefix('admin')->name('admin.')->group(function () {

    // -- Admin Auth (guest admin) -----------------------------------
    Route::middleware('guest')->group(function () {
        Route::get('/login', [\App\Http\Controllers\Admin\Auth\LoginController::class, 'index'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Admin\Auth\LoginController::class, 'store'])->name('login.store');

        Route::get('/forgot-password', [\App\Http\Controllers\Admin\Auth\ForgotPasswordController::class, 'index'])->name('password.request');
        Route::post('/forgot-password', [\App\Http\Controllers\Admin\Auth\ForgotPasswordController::class, 'store'])->name('password.email');

        Route::get('/reset-password/{token}', [\App\Http\Controllers\Admin\Auth\ResetPasswordController::class, 'index'])->name('password.reset');
        Route::post('/reset-password', [\App\Http\Controllers\Admin\Auth\ResetPasswordController::class, 'store'])->name('password.update');
    });

    // -- Admin Panel (sudah login, role: admin) ---------------------
    Route::middleware(['auth', 'role:admin'])->group(function () {

        Route::post('/logout', [\App\Http\Controllers\Admin\Auth\LoginController::class, 'destroy'])->name('logout');

        // Dashboard
        Route::middleware('permission:dashboard.lihat')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        });

        // -- Dynamic Platform (aplikasi mobile): izin aplikasi.kelola --
        // -- Dynamic Platform: Katalog Komponen (global, hanya baca) -
        // URL: /admin/components | /admin/components/{key}   Nama: admin.components.*
        Route::middleware('permission:aplikasi.kelola')->group(function () {
            Route::get('mobile-preview', [\App\Http\Controllers\Admin\MobilePreviewController::class, 'index'])->name('mobile-preview');
            Route::get('components', [\App\Http\Controllers\Admin\ComponentController::class, 'index'])->name('components.index');
            Route::get('components/{componentDefinition:key}', [\App\Http\Controllers\Admin\ComponentController::class, 'show'])->name('components.show');

            // -- Dynamic Platform: Manajemen Aplikasi -------------------
            // URL: /admin/applications   Nama: admin.applications.*
            Route::resource('applications', \App\Http\Controllers\Admin\ApplicationController::class)->except('show');

            // -- Dynamic Platform: Asset, Branding, Tema, Navigasi, Data Source, Template, Layout --
            // URL: /admin/applications/{application}/assets | branding | icon | themes | navigation | data-sources | templates | layouts
            Route::prefix('applications/{application}')
                ->name('applications.')
                ->scopeBindings()
                ->group(function () {
                    // Publikasi konfigurasi (mobile / web)
                    Route::get('publications', [\App\Http\Controllers\Admin\ApplicationPublicationController::class, 'index'])->name('publications.index');
                    Route::post('publications/{platform}/publish', [\App\Http\Controllers\Admin\ApplicationPublicationController::class, 'publish'])->whereIn('platform', ['mobile', 'web'])->name('publications.publish');
                    Route::post('publications/{publication}/rollback', [\App\Http\Controllers\Admin\ApplicationPublicationController::class, 'rollback'])->whereNumber('publication')->name('publications.rollback');
                    // Sinkron brand dari Pengaturan ke aplikasi ini (W2.2)
                    Route::get('brand-sync', [\App\Http\Controllers\Admin\ApplicationBrandSyncController::class, 'show'])->name('brand-sync.show');
                    Route::post('brand-sync', [\App\Http\Controllers\Admin\ApplicationBrandSyncController::class, 'run'])->name('brand-sync.run');
                    // Asset & Branding
                    Route::get('assets', [\App\Http\Controllers\Admin\ApplicationAssetController::class, 'index'])->name('assets.index');
                    Route::post('assets', [\App\Http\Controllers\Admin\ApplicationAssetController::class, 'store'])->name('assets.store');
                    Route::delete('assets/{asset}', [\App\Http\Controllers\Admin\ApplicationAssetController::class, 'destroy'])->name('assets.destroy');

                    Route::post('branding', [\App\Http\Controllers\Admin\ApplicationBrandingController::class, 'store'])->name('branding.store');
                    Route::delete('branding/{branding}', [\App\Http\Controllers\Admin\ApplicationBrandingController::class, 'destroy'])->name('branding.destroy');

                    Route::delete('icon', [\App\Http\Controllers\Admin\ApplicationBrandingController::class, 'clearIcon'])->name('icon.destroy');

                    // Tema
                    Route::get('themes', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'index'])->name('themes.index');
                    Route::get('themes/create', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'create'])->name('themes.create');
                    Route::post('themes', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'store'])->name('themes.store');
                    Route::get('themes/{theme}/edit', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'edit'])->name('themes.edit');
                    Route::put('themes/{theme}', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'update'])->name('themes.update');
                    Route::delete('themes/{theme}', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'destroy'])->name('themes.destroy');
                    Route::post('themes/{theme}/freeze', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'freeze'])->name('themes.freeze');
                    Route::post('themes/{theme}/discard', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'discard'])->name('themes.discard');
                    Route::post('themes/{theme}/default', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'makeDefault'])->name('themes.default');
                    Route::post('themes/{theme}/versions/{version}/restore', [\App\Http\Controllers\Admin\ApplicationThemeController::class, 'restore'])->name('themes.versions.restore');

                // Navigasi
                // Nama parameter {navigationMenu} harus persis begini agar scopeBindings
                // menemukan relasi Application::navigationMenus().
                Route::get('navigation', [\App\Http\Controllers\Admin\ApplicationNavigationController::class, 'index'])->name('navigation.index');
                    Route::get('navigation/create', [\App\Http\Controllers\Admin\ApplicationNavigationController::class, 'create'])->name('navigation.create');
                    Route::post('navigation', [\App\Http\Controllers\Admin\ApplicationNavigationController::class, 'store'])->name('navigation.store');
                    Route::get('navigation/{navigationMenu}/edit', [\App\Http\Controllers\Admin\ApplicationNavigationController::class, 'edit'])->name('navigation.edit');
                    Route::put('navigation/{navigationMenu}', [\App\Http\Controllers\Admin\ApplicationNavigationController::class, 'update'])->name('navigation.update');
                    Route::delete('navigation/{navigationMenu}', [\App\Http\Controllers\Admin\ApplicationNavigationController::class, 'destroy'])->name('navigation.destroy');

                // Data Source
                // Nama parameter {dataSource} harus persis begini (relasi Application::dataSources()).
                Route::get('data-sources', [\App\Http\Controllers\Admin\ApplicationDataSourceController::class, 'index'])->name('data-sources.index');
                Route::get('data-sources/create', [\App\Http\Controllers\Admin\ApplicationDataSourceController::class, 'create'])->name('data-sources.create');
                Route::post('data-sources', [\App\Http\Controllers\Admin\ApplicationDataSourceController::class, 'store'])->name('data-sources.store');
                Route::get('data-sources/{dataSource}/edit', [\App\Http\Controllers\Admin\ApplicationDataSourceController::class, 'edit'])->name('data-sources.edit');
                Route::put('data-sources/{dataSource}', [\App\Http\Controllers\Admin\ApplicationDataSourceController::class, 'update'])->name('data-sources.update');
                Route::delete('data-sources/{dataSource}', [\App\Http\Controllers\Admin\ApplicationDataSourceController::class, 'destroy'])->name('data-sources.destroy');

                // Template
                // Rute dengan scoped binding hanya menemukan template MILIK aplikasi ini,
                // jadi template sistem tidak bisa diedit, dibekukan, atau dihapus lewat rute-rute ini.
                Route::get('templates', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'index'])->name('templates.index');
                Route::get('templates/create', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'create'])->name('templates.create');
                Route::post('templates', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'store'])->name('templates.store');
                Route::get('templates/{template}/edit', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'edit'])->name('templates.edit');
                Route::put('templates/{template}', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'update'])->name('templates.update');
                Route::delete('templates/{template}', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'destroy'])->name('templates.destroy');
                Route::post('templates/{template}/toggle', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'toggle'])->name('templates.toggle');
                Route::post('templates/{template}/freeze', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'freeze'])->name('templates.freeze');
                Route::post('templates/{template}/discard', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'discard'])->name('templates.discard');
                Route::post('templates/{template}/versions/{version}/restore', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'restore'])->name('templates.versions.restore');

                // Rute yang boleh menyentuh template sistem (pemeriksaan akses ada di controller)
                Route::get('templates/{template}/preview', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'preview'])->withoutScopedBindings()->name('templates.preview');
                Route::get('templates/{template}/duplicate', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'duplicateForm'])->withoutScopedBindings()->name('templates.duplicate');
                Route::post('templates/{template}/duplicate', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'duplicate'])->withoutScopedBindings()->name('templates.duplicate.store');
                Route::post('templates/{template}/use', [\App\Http\Controllers\Admin\ApplicationTemplateController::class, 'activate'])->withoutScopedBindings()->name('templates.use');

                // Layout (Visual Layout Builder)  <<< BARU
                // Parameter {layout} dan {version} harus persis begini (relasi Application::layouts() dan AppLayout::versions()).
                Route::get('layouts', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'index'])->name('layouts.index');
                Route::get('layouts/create', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'create'])->name('layouts.create');
                Route::post('layouts', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'store'])->name('layouts.store');
                Route::get('layouts/{layout}/builder', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'builder'])->name('layouts.builder');
                Route::post('layouts/{layout}/save', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'save'])->name('layouts.save');
                Route::get('layouts/{layout}/preview', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'preview'])->name('layouts.preview');
                Route::get('layouts/{layout}/duplicate', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'duplicateForm'])->name('layouts.duplicate');
                Route::post('layouts/{layout}/duplicate', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'duplicate'])->name('layouts.duplicate.store');
                Route::post('layouts/{layout}/toggle', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'toggle'])->name('layouts.toggle');
                Route::post('layouts/{layout}/freeze', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'freeze'])->name('layouts.freeze');
                Route::post('layouts/{layout}/discard', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'discard'])->name('layouts.discard');
                Route::post('layouts/{layout}/versions/{version}/restore', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'restore'])->name('layouts.versions.restore');
                Route::delete('layouts/{layout}', [\App\Http\Controllers\Admin\ApplicationLayoutController::class, 'destroy'])->name('layouts.destroy');
                });
        });

        // -- Rinova Academy: izin academy.kelola ---------------------
        // -- Manajemen Kursus ---------------------------------------
        Route::middleware('permission:academy.kelola')->group(function () {
            Route::resource('courses', \App\Http\Controllers\Admin\CourseController::class);
            Route::resource('courses.chapters', \App\Http\Controllers\Admin\CourseChapterController::class);
            Route::resource('courses.chapters.lessons', \App\Http\Controllers\Admin\CourseLessonController::class);
            Route::post('courses/{course}/chapters/reorder', [\App\Http\Controllers\Admin\CourseChapterController::class, 'reorder'])->name('courses.chapters.reorder');
            Route::post('courses/{course}/chapters/{chapter}/lessons/reorder', [\App\Http\Controllers\Admin\CourseLessonController::class, 'reorder'])->name('courses.chapters.lessons.reorder');

            // Kategori, Level, Tag
            Route::resource('categories', \App\Http\Controllers\Admin\CourseCategoryController::class);
            Route::resource('levels', \App\Http\Controllers\Admin\CourseLevelController::class);
            Route::resource('tags', \App\Http\Controllers\Admin\TagController::class);
        });

        // -- Pengguna dan peran (W1.4) --------------------------------
        // Lihat: pengguna.lihat. Tambah/ubah/hapus: pengguna.kelola (dicek di UserController).
        Route::middleware('permission:pengguna.lihat')->group(function () {
            Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        });
        Route::middleware('permission:peran.kelola')->group(function () {
            Route::get('roles', [\App\Http\Controllers\Admin\RoleController::class, 'index'])->name('roles.index');
            Route::put('roles/{role}', [\App\Http\Controllers\Admin\RoleController::class, 'update'])->name('roles.update');
        });

        // -- Audit log (W1.5): izin auditlog.lihat --------------------
        Route::middleware('permission:auditlog.lihat')->group(function () {
            Route::get('audit-logs', [\App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('audit-logs/export', [\App\Http\Controllers\Admin\AuditLogController::class, 'export'])->middleware('throttle:10,1')->name('audit-logs.export');
            Route::get('audit-logs/{activityLog}', [\App\Http\Controllers\Admin\AuditLogController::class, 'show'])->whereNumber('activityLog')->name('audit-logs.show');
        });

        // -- Enrollment ----------------------------------------------
        Route::middleware('permission:academy.kelola')->group(function () {
            Route::resource('enrollments', \App\Http\Controllers\Admin\EnrollmentController::class)->only(['index', 'show', 'destroy']);
            Route::patch('enrollments/{enrollment}/toggle-access', [\App\Http\Controllers\Admin\EnrollmentController::class, 'toggleAccess'])->name('enrollments.toggleAccess');
        });

        // -- Verifikasi YouTube -------------------------------------
        Route::middleware('permission:academy.verifikasi')->group(function () {
            Route::get('verifications', [\App\Http\Controllers\Admin\YoutubeVerificationController::class, 'index'])->name('verifications.index');
            Route::get('verifications/{verification}', [\App\Http\Controllers\Admin\YoutubeVerificationController::class, 'show'])->name('verifications.show');
            Route::patch('verifications/{verification}/approve', [\App\Http\Controllers\Admin\YoutubeVerificationController::class, 'approve'])->name('verifications.approve');
            Route::patch('verifications/{verification}/reject', [\App\Http\Controllers\Admin\YoutubeVerificationController::class, 'reject'])->name('verifications.reject');
        });

        // -- Pembayaran (W4.1): lihat keuangan.lihat, aksi keuangan.kelola --
        Route::middleware('permission:keuangan.lihat')->group(function () {
            Route::get('payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/{payment}', [\App\Http\Controllers\Admin\PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
            Route::get('payments/{payment}/status', [\App\Http\Controllers\Admin\PaymentController::class, 'status'])->whereNumber('payment')->middleware('throttle:30,1')->name('payments.status');
        });
        Route::middleware('permission:keuangan.kelola')->group(function () {
            Route::post('payments/test', [\App\Http\Controllers\Admin\PaymentController::class, 'test'])->middleware('throttle:10,1')->name('payments.test');
            Route::post('payments/{payment}/check', [\App\Http\Controllers\Admin\PaymentController::class, 'check'])->whereNumber('payment')->middleware('throttle:20,1')->name('payments.check');
        });

        // -- Penarikan saldo seller (W8.2): lihat keuangan.lihat, proses keuangan.kelola --
        Route::middleware('permission:keuangan.lihat')->group(function () {
            Route::get('market/withdrawals', [\App\Http\Controllers\Admin\MarketWithdrawalController::class, 'index'])->name('market.withdrawals.index');
        });
        Route::middleware('permission:keuangan.kelola')->group(function () {
            Route::post('market/withdrawals/{withdrawal}/process', [\App\Http\Controllers\Admin\MarketWithdrawalController::class, 'process'])->whereNumber('withdrawal')->name('market.withdrawals.process');
            Route::put('market/withdrawals/settings', [\App\Http\Controllers\Admin\MarketWithdrawalController::class, 'settings'])->name('market.withdrawals.settings');
        });

        // -- Saldo member (W10.1): lihat keuangan.lihat, ubah keuangan.kelola --
        Route::middleware('permission:keuangan.lihat')->group(function () {
            Route::get('wallet', [\App\Http\Controllers\Admin\WalletController::class, 'index'])->name('wallet.index');
            Route::get('wallet/withdrawals', [\App\Http\Controllers\Admin\WalletController::class, 'withdrawals'])->name('wallet.withdrawals.index');
            Route::get('wallet/{user}', [\App\Http\Controllers\Admin\WalletController::class, 'show'])->whereNumber('user')->name('wallet.show');
        });
        Route::middleware('permission:keuangan.kelola')->group(function () {
            Route::put('wallet/settings', [\App\Http\Controllers\Admin\WalletController::class, 'settings'])->name('wallet.settings');
            Route::post('wallet/withdrawals/{withdrawal}/process', [\App\Http\Controllers\Admin\WalletController::class, 'process'])->whereNumber('withdrawal')->name('wallet.withdrawals.process');
            Route::post('wallet/{user}/adjust', [\App\Http\Controllers\Admin\WalletController::class, 'adjust'])->whereNumber('user')->middleware('throttle:20,1')->name('wallet.adjust');
            Route::post('wallet/{user}/freeze', [\App\Http\Controllers\Admin\WalletController::class, 'freeze'])->whereNumber('user')->name('wallet.freeze');
        });

        // -- Rinova Market (W8.1): izin market.kelola ------------------------
        Route::middleware('permission:market.kelola')->prefix('market')->name('market.')->group(function () {
            Route::get('sellers', [\App\Http\Controllers\Admin\MarketController::class, 'sellers'])->name('sellers.index');
            Route::get('sellers/{seller}', [\App\Http\Controllers\Admin\MarketController::class, 'seller'])->whereNumber('seller')->name('sellers.show');
            Route::post('sellers/{seller}/review', [\App\Http\Controllers\Admin\MarketController::class, 'reviewSeller'])->whereNumber('seller')->name('sellers.review');
            Route::get('products', [\App\Http\Controllers\Admin\MarketController::class, 'products'])->name('products.index');
            Route::get('products/{product}', [\App\Http\Controllers\Admin\MarketController::class, 'product'])->name('products.show');
            Route::get('products/{product}/file', [\App\Http\Controllers\Admin\MarketController::class, 'productFile'])->name('products.file');
            Route::post('products/{product}/review', [\App\Http\Controllers\Admin\MarketController::class, 'reviewProduct'])->name('products.review');
            Route::get('orders', [\App\Http\Controllers\Admin\MarketController::class, 'orders'])->name('orders.index');
            Route::put('settings', [\App\Http\Controllers\Admin\MarketController::class, 'settings'])->name('settings');
        });

        // -- Rinova Digital (W7.1): izin digital.kelola ----------------------
        Route::middleware('permission:digital.kelola')->prefix('digital')->name('digital.')->group(function () {
            Route::get('products', [\App\Http\Controllers\Admin\DigitalProductController::class, 'index'])->name('products.index');
            Route::get('products/create', [\App\Http\Controllers\Admin\DigitalProductController::class, 'create'])->name('products.create');
            Route::post('products', [\App\Http\Controllers\Admin\DigitalProductController::class, 'store'])->name('products.store');
            Route::get('products/{product}/edit', [\App\Http\Controllers\Admin\DigitalProductController::class, 'edit'])->name('products.edit');
            Route::put('products/{product}', [\App\Http\Controllers\Admin\DigitalProductController::class, 'update'])->name('products.update');
            Route::get('orders', [\App\Http\Controllers\Admin\DigitalProductController::class, 'orders'])->name('orders.index');
        });

        // -- Rinova Tech (W6.1): izin tech.kelola --------------------------
        Route::middleware('permission:tech.kelola')->prefix('tech')->name('tech.')->group(function () {
            Route::get('leads', [\App\Http\Controllers\Admin\TechLeadController::class, 'index'])->name('leads.index');
            Route::get('leads/{lead}', [\App\Http\Controllers\Admin\TechLeadController::class, 'show'])->whereNumber('lead')->name('leads.show');
            Route::patch('leads/{lead}', [\App\Http\Controllers\Admin\TechLeadController::class, 'update'])->whereNumber('lead')->name('leads.update');
            Route::post('leads/{lead}/quote', [\App\Http\Controllers\Admin\TechLeadController::class, 'quote'])->whereNumber('lead')->name('leads.quote');

            Route::get('quotations', [\App\Http\Controllers\Admin\TechQuotationController::class, 'index'])->name('quotations.index');
            Route::get('quotations/create', [\App\Http\Controllers\Admin\TechQuotationController::class, 'create'])->name('quotations.create');
            Route::post('quotations', [\App\Http\Controllers\Admin\TechQuotationController::class, 'store'])->name('quotations.store');
            Route::get('quotations/{quotation}', [\App\Http\Controllers\Admin\TechQuotationController::class, 'show'])->whereNumber('quotation')->name('quotations.show');
            Route::get('quotations/{quotation}/edit', [\App\Http\Controllers\Admin\TechQuotationController::class, 'edit'])->whereNumber('quotation')->name('quotations.edit');
            Route::put('quotations/{quotation}', [\App\Http\Controllers\Admin\TechQuotationController::class, 'update'])->whereNumber('quotation')->name('quotations.update');
            Route::post('quotations/{quotation}/send', [\App\Http\Controllers\Admin\TechQuotationController::class, 'send'])->whereNumber('quotation')->name('quotations.send');
            Route::delete('quotations/{quotation}', [\App\Http\Controllers\Admin\TechQuotationController::class, 'destroy'])->whereNumber('quotation')->name('quotations.destroy');

            Route::get('projects', [\App\Http\Controllers\Admin\TechProjectController::class, 'index'])->name('projects.index');
            Route::get('projects/{project}', [\App\Http\Controllers\Admin\TechProjectController::class, 'show'])->whereNumber('project')->name('projects.show');
            Route::put('projects/{project}', [\App\Http\Controllers\Admin\TechProjectController::class, 'update'])->whereNumber('project')->name('projects.update');
            Route::post('projects/{project}/milestones', [\App\Http\Controllers\Admin\TechProjectController::class, 'addMilestone'])->whereNumber('project')->name('projects.milestones.store');
            Route::patch('milestones/{milestone}', [\App\Http\Controllers\Admin\TechProjectController::class, 'milestoneStatus'])->whereNumber('milestone')->name('milestones.status');
            Route::delete('milestones/{milestone}', [\App\Http\Controllers\Admin\TechProjectController::class, 'deleteMilestone'])->whereNumber('milestone')->name('milestones.destroy');
            Route::post('projects/{project}/updates', [\App\Http\Controllers\Admin\TechProjectController::class, 'postUpdate'])->whereNumber('project')->name('projects.updates.store');
            Route::post('projects/{project}/invoices', [\App\Http\Controllers\Admin\TechProjectController::class, 'createInvoice'])->whereNumber('project')->name('projects.invoices.store');
            Route::post('invoices/{invoice}/paid', [\App\Http\Controllers\Admin\TechProjectController::class, 'markPaid'])->whereNumber('invoice')->name('invoices.paid');
            Route::post('invoices/{invoice}/cancel', [\App\Http\Controllers\Admin\TechProjectController::class, 'cancelInvoice'])->whereNumber('invoice')->name('invoices.cancel');
        });

        // -- Rinova Pay (W5.1): izin pay.kelola ---------------------------
        Route::middleware('permission:pay.kelola')->prefix('ppob')->name('ppob.')->group(function () {
            Route::get('products', [\App\Http\Controllers\Admin\PpobProductController::class, 'index'])->name('products.index');
            Route::post('products/sync', [\App\Http\Controllers\Admin\PpobProductController::class, 'sync'])->middleware('throttle:6,1')->name('products.sync');
            Route::post('products/bulk', [\App\Http\Controllers\Admin\PpobProductController::class, 'bulk'])->name('products.bulk');
            Route::patch('products/{product}', [\App\Http\Controllers\Admin\PpobProductController::class, 'update'])->whereNumber('product')->name('products.update');
            Route::put('margins', [\App\Http\Controllers\Admin\PpobProductController::class, 'margins'])->name('margins');
            Route::get('transactions', [\App\Http\Controllers\Admin\PpobTransactionController::class, 'index'])->name('transactions.index');
            Route::get('transactions/{transaction}', [\App\Http\Controllers\Admin\PpobTransactionController::class, 'show'])->whereNumber('transaction')->name('transactions.show');
            Route::post('transactions/{transaction}/check', [\App\Http\Controllers\Admin\PpobTransactionController::class, 'check'])->whereNumber('transaction')->middleware('throttle:20,1')->name('transactions.check');
            Route::post('transactions/{transaction}/refund', [\App\Http\Controllers\Admin\PpobTransactionController::class, 'refund'])->whereNumber('transaction')->name('transactions.refund');
        });

        // -- Order --------------------------------------------------
        Route::middleware('permission:academy.order')->group(function () {
            Route::resource('orders', \App\Http\Controllers\Admin\OrderController::class)->only(['index', 'show']);
        });

        // -- Review -------------------------------------------------
        Route::middleware('permission:academy.kelola')->group(function () {
            Route::resource('reviews', \App\Http\Controllers\Admin\ReviewController::class)->only(['index', 'destroy']);
            Route::patch('reviews/{review}/toggle', [\App\Http\Controllers\Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
        });

        // -- Konten website: izin konten.kelola ----------------------
        // -- Blog ---------------------------------------------------
        Route::middleware('permission:konten.kelola')->group(function () {
            Route::resource('blogs', \App\Http\Controllers\Admin\BlogController::class);
            Route::resource('blog-categories', \App\Http\Controllers\Admin\BlogCategoryController::class);
            Route::resource('blog-comments', \App\Http\Controllers\Admin\BlogCommentController::class)->only(['index', 'destroy']);
            Route::patch('blog-comments/{comment}/toggle', [\App\Http\Controllers\Admin\BlogCommentController::class, 'toggle'])->name('blog-comments.toggle');

            // -- Portfolio ----------------------------------------------
            Route::resource('portfolios', \App\Http\Controllers\Admin\PortfolioController::class);
            Route::post('portfolios/reorder', [\App\Http\Controllers\Admin\PortfolioController::class, 'reorder'])->name('portfolios.reorder');

            // -- Konten Halaman -----------------------------------------
            Route::resource('testimonials', \App\Http\Controllers\Admin\TestimonialController::class);
            Route::resource('faqs', \App\Http\Controllers\Admin\FaqController::class);
            Route::resource('banners', \App\Http\Controllers\Admin\BannerController::class);
            Route::resource('social-links', \App\Http\Controllers\Admin\SocialLinkController::class);
        });

        // -- Pesan Masuk --------------------------------------------
        Route::middleware('permission:pesan.kelola')->group(function () {
            Route::get('contacts', [\App\Http\Controllers\Admin\ContactController::class, 'index'])->name('contacts.index');
            Route::get('contacts/{contact}', [\App\Http\Controllers\Admin\ContactController::class, 'show'])->name('contacts.show');
            Route::patch('contacts/{contact}/read', [\App\Http\Controllers\Admin\ContactController::class, 'markRead'])->name('contacts.read');
            Route::delete('contacts/{contact}', [\App\Http\Controllers\Admin\ContactController::class, 'destroy'])->name('contacts.destroy');

            // -- Newsletter ---------------------------------------------
            Route::get('newsletters', [\App\Http\Controllers\Admin\NewsletterController::class, 'index'])->name('newsletters.index');
            Route::delete('newsletters/{newsletter}', [\App\Http\Controllers\Admin\NewsletterController::class, 'destroy'])->name('newsletters.destroy');
        });

        // -- Diskusi ------------------------------------------------
        Route::middleware('permission:academy.diskusi')->group(function () {
            Route::resource('discussions', \App\Http\Controllers\Admin\DiscussionController::class)->only(['index', 'show', 'destroy']);
            Route::resource('discussion-replies', \App\Http\Controllers\Admin\DiscussionReplyController::class)->only(['destroy']);
        });

        // -- Pengaturan (W1.3): hanya untuk izin pengaturan.kelola -----
        Route::middleware('permission:pengaturan.kelola')->group(function () {
            Route::get('system/health', [\App\Http\Controllers\Admin\SystemHealthController::class, 'index'])->name('system.health');
            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('settings/test-mail', [SettingController::class, 'testMail'])
                ->middleware('throttle:3,1')
                ->name('settings.test-mail');
        });
    });
});