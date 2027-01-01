<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Menu sidebar panel admin RINOVA.
 *
 * Setiap item hanya tampil kalau:
 *   - rutenya ada,
 *   - user punya izinnya (superadmin selalu lolos lewat Gate::before),
 *   - lininya aktif (kalau item terikat ke satu lini).
 *
 * Kunci item:
 *   label, icon (Font Awesome), route, active (pola routeIs),
 *   can (nama izin), line (key lini, opsional), badge (key AdminBadges, opsional)
 */
final class AdminMenu
{
    /** @return array<int, array{title:string, items:array<int, array<string,mixed>>}> */
    public static function definition(): array
    {
        return [
            ['title' => 'Ringkasan', 'items' => [
                ['label' => 'Dashboard', 'icon' => 'fas fa-chart-line', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'can' => 'dashboard.lihat'],
            ]],
            ['title' => 'Rinova Academy', 'line' => 'academy', 'items' => [
                ['label' => 'Kursus', 'icon' => 'fas fa-book', 'route' => 'admin.courses.index', 'active' => 'admin.courses.*', 'can' => 'academy.kelola'],
                ['label' => 'Kategori', 'icon' => 'fas fa-tags', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'can' => 'academy.kelola'],
                ['label' => 'Level', 'icon' => 'fas fa-layer-group', 'route' => 'admin.levels.index', 'active' => 'admin.levels.*', 'can' => 'academy.kelola'],
                ['label' => 'Tags', 'icon' => 'fas fa-hashtag', 'route' => 'admin.tags.index', 'active' => 'admin.tags.*', 'can' => 'academy.kelola'],
                ['label' => 'Enrollment', 'icon' => 'fas fa-graduation-cap', 'route' => 'admin.enrollments.index', 'active' => 'admin.enrollments.*', 'can' => 'academy.kelola'],
                ['label' => 'Order', 'icon' => 'fas fa-shopping-cart', 'route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'can' => 'academy.order'],
                ['label' => 'Verifikasi YouTube', 'icon' => 'fab fa-youtube', 'route' => 'admin.verifications.index', 'active' => 'admin.verifications.*', 'can' => 'academy.verifikasi', 'badge' => 'verifications'],
                ['label' => 'Review', 'icon' => 'fas fa-star', 'route' => 'admin.reviews.index', 'active' => 'admin.reviews.*', 'can' => 'academy.kelola'],
                ['label' => 'Forum Diskusi', 'icon' => 'fas fa-comments', 'route' => 'admin.discussions.index', 'active' => 'admin.discussions.*', 'can' => 'academy.diskusi'],
            ]],
            ['title' => 'Keuangan', 'items' => [
                ['label' => 'Pembayaran', 'icon' => 'fas fa-qrcode', 'route' => 'admin.payments.index', 'active' => 'admin.payments.*', 'can' => 'keuangan.lihat'],
                ['label' => 'Saldo Member', 'icon' => 'fas fa-wallet', 'route' => 'admin.wallet.index', 'active' => ['admin.wallet.index', 'admin.wallet.show'], 'can' => 'keuangan.lihat'],
                ['label' => 'Penarikan Saldo', 'icon' => 'fas fa-money-check-alt', 'route' => 'admin.wallet.withdrawals.index', 'active' => 'admin.wallet.withdrawals.*', 'can' => 'keuangan.lihat', 'badge' => 'wallet_withdrawals'],
                ['label' => 'Penarikan Seller', 'icon' => 'fas fa-hand-holding-usd', 'route' => 'admin.market.withdrawals.index', 'active' => 'admin.market.withdrawals.*', 'can' => 'keuangan.lihat', 'badge' => 'market_withdrawals'],
            ]],
            ['title' => 'Rinova Tech', 'items' => [
                ['label' => 'Konsultasi', 'icon' => 'fas fa-inbox', 'route' => 'admin.tech.leads.index', 'active' => 'admin.tech.leads.*', 'can' => 'tech.kelola', 'badge' => 'tech_leads'],
                ['label' => 'Penawaran', 'icon' => 'fas fa-file-invoice', 'route' => 'admin.tech.quotations.index', 'active' => 'admin.tech.quotations.*', 'can' => 'tech.kelola'],
                ['label' => 'Proyek', 'icon' => 'fas fa-tasks', 'route' => 'admin.tech.projects.index', 'active' => 'admin.tech.projects.*', 'can' => 'tech.kelola'],
            ]],
            ['title' => 'Rinova Market', 'items' => [
                ['label' => 'Seller', 'icon' => 'fas fa-store', 'route' => 'admin.market.sellers.index', 'active' => 'admin.market.sellers.*', 'can' => 'market.kelola', 'badge' => 'market_sellers'],
                ['label' => 'Review Produk', 'icon' => 'fas fa-clipboard-check', 'route' => 'admin.market.products.index', 'active' => 'admin.market.products.*', 'can' => 'market.kelola', 'badge' => 'market_review'],
                ['label' => 'Order Market', 'icon' => 'fas fa-shopping-bag', 'route' => 'admin.market.orders.index', 'active' => 'admin.market.orders.*', 'can' => 'market.kelola'],
            ]],
            ['title' => 'Rinova Digital', 'items' => [
                ['label' => 'Produk Digital', 'icon' => 'fas fa-box-open', 'route' => 'admin.digital.products.index', 'active' => 'admin.digital.products.*', 'can' => 'digital.kelola'],
                ['label' => 'Order Digital', 'icon' => 'fas fa-receipt', 'route' => 'admin.digital.orders.index', 'active' => 'admin.digital.orders.*', 'can' => 'digital.kelola'],
            ]],
            ['title' => 'Rinova Pay', 'items' => [
                ['label' => 'Produk PPOB', 'icon' => 'fas fa-mobile-alt', 'route' => 'admin.ppob.products.index', 'active' => 'admin.ppob.products.*', 'can' => 'pay.kelola'],
                ['label' => 'Transaksi PPOB', 'icon' => 'fas fa-exchange-alt', 'route' => 'admin.ppob.transactions.index', 'active' => 'admin.ppob.transactions.*', 'can' => 'pay.kelola'],
            ]],
            ['title' => 'Konten Website', 'items' => [
                ['label' => 'Blog', 'icon' => 'fas fa-newspaper', 'route' => 'admin.blogs.index', 'active' => 'admin.blogs.*', 'can' => 'konten.kelola'],
                ['label' => 'Kategori Blog', 'icon' => 'fas fa-folder', 'route' => 'admin.blog-categories.index', 'active' => 'admin.blog-categories.*', 'can' => 'konten.kelola'],
                ['label' => 'Komentar Blog', 'icon' => 'far fa-comment-dots', 'route' => 'admin.blog-comments.index', 'active' => 'admin.blog-comments.*', 'can' => 'konten.kelola'],
                ['label' => 'Portfolio', 'icon' => 'fas fa-briefcase', 'route' => 'admin.portfolios.index', 'active' => 'admin.portfolios.*', 'can' => 'konten.kelola'],
                ['label' => 'Testimoni', 'icon' => 'fas fa-quote-left', 'route' => 'admin.testimonials.index', 'active' => 'admin.testimonials.*', 'can' => 'konten.kelola'],
                ['label' => 'FAQ', 'icon' => 'fas fa-question-circle', 'route' => 'admin.faqs.index', 'active' => 'admin.faqs.*', 'can' => 'konten.kelola'],
                ['label' => 'Banner', 'icon' => 'fas fa-images', 'route' => 'admin.banners.index', 'active' => 'admin.banners.*', 'can' => 'konten.kelola'],
                ['label' => 'Social Links', 'icon' => 'fas fa-share-alt', 'route' => 'admin.social-links.index', 'active' => 'admin.social-links.*', 'can' => 'konten.kelola'],
            ]],
            ['title' => 'Pesan', 'items' => [
                ['label' => 'Pesan Masuk', 'icon' => 'fas fa-envelope', 'route' => 'admin.contacts.index', 'active' => 'admin.contacts.*', 'can' => 'pesan.kelola', 'badge' => 'contacts'],
                ['label' => 'Newsletter', 'icon' => 'fas fa-paper-plane', 'route' => 'admin.newsletters.index', 'active' => 'admin.newsletters.*', 'can' => 'pesan.kelola'],
            ]],
            ['title' => 'Aplikasi Mobile', 'items' => [
                ['label' => 'Aplikasi', 'icon' => 'fas fa-mobile-alt', 'route' => 'admin.applications.index', 'active' => 'admin.applications.*', 'can' => 'aplikasi.kelola'],
                ['label' => 'Pratinjau HP', 'icon' => 'fas fa-mobile', 'route' => 'admin.mobile-preview', 'active' => 'admin.mobile-preview', 'can' => 'aplikasi.kelola'],
                ['label' => 'Katalog Komponen', 'icon' => 'fas fa-puzzle-piece', 'route' => 'admin.components.index', 'active' => 'admin.components.*', 'can' => 'aplikasi.kelola'],
            ]],
            ['title' => 'Sistem', 'items' => [
                ['label' => 'Pengguna', 'icon' => 'fas fa-users', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'can' => 'pengguna.lihat'],
                ['label' => 'Peran & Izin', 'icon' => 'fas fa-key', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'can' => 'peran.kelola'],
                ['label' => 'Audit Log', 'icon' => 'fas fa-history', 'route' => 'admin.audit-logs.index', 'active' => 'admin.audit-logs.*', 'can' => 'auditlog.lihat'],
                ['label' => 'Kesehatan Sistem', 'icon' => 'fas fa-heartbeat', 'route' => 'admin.system.health', 'active' => 'admin.system.*', 'can' => 'pengaturan.kelola'],
                ['label' => 'Pengaturan', 'icon' => 'fas fa-cog', 'route' => 'admin.settings.index', 'active' => 'admin.settings.*', 'can' => 'pengaturan.kelola'],
            ]],
        ];
    }

    /** Menu yang boleh dilihat user ini. Grup kosong dibuang. */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $badges = AdminBadges::all();
        $groups = [];

        foreach (self::definition() as $group) {
            if (! empty($group['line']) && ! Rinova::lineEnabled($group['line'])) {
                continue;
            }

            $items = [];
            foreach ($group['items'] as $item) {
                if (! Route::has($item['route'])) {
                    continue;
                }
                if (! empty($item['line']) && ! Rinova::lineEnabled($item['line'])) {
                    continue;
                }
                if (! empty($item['can']) && ! $user->can($item['can'])) {
                    continue;
                }

                $item['url'] = route($item['route']);
                $item['is_active'] = request()->routeIs($item['active'] ?? $item['route']);
                $item['count'] = ! empty($item['badge']) ? (int) ($badges[$item['badge']] ?? 0) : 0;
                $items[] = $item;
            }

            if ($items !== []) {
                $groups[] = ['title' => $group['title'], 'items' => $items];
            }
        }

        return $groups;
    }
}