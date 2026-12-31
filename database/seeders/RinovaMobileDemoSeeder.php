<?php

namespace Database\Seeders;

use App\Enums\RecordStatus;
use App\Models\AppLayout;
use App\Models\Application;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\DataSourceService;
use App\Services\LayoutService;
use App\Services\NavigationService;
use App\Services\PublicationService;
use App\Services\PublicConfigService;
use App\Services\TemplateService;
use App\Services\ThemeService;
use App\Support\Rinova;
use App\Support\ThemeTokenSchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * CONTOH LENGKAP menu "Aplikasi Mobile" (W9.2) - untuk belajar.
 *
 *   php artisan db:seed --class=RinovaMobileDemoSeeder
 *
 * Gambaran besarnya: aplikasi Flutter TIDAK menyimpan tampilan di dalam APK.
 * Tampilan (warna, halaman, isi halaman, menu bawah) disusun admin di web,
 * lalu "dipublikasikan". Flutter membaca hasil publikasi lewat API:
 *
 *   GET /api/v1/app/rinova-demo/mobile/config      semua sekaligus
 *   GET /api/v1/app/rinova-demo/mobile/theme       warna dan ukuran
 *   GET /api/v1/app/rinova-demo/mobile/navigation  menu bawah
 *   GET /api/v1/app/rinova-demo/mobile/layouts/home  isi satu halaman
 *
 * Urutan yang dibuat seeder ini (sama dengan urutan klik di admin):
 *   0. Katalog Komponen  : daftar "balok lego" yang dikenal Flutter (text, button, banner, ...)
 *   1. Aplikasi          : wadah, punya key unik "rinova-demo"
 *   2. Data Source       : alamat API data yang boleh dipakai komponen (banner, kursus, FAQ, ...)
 *   3. Tema              : warna terang/gelap, font, radius
 *   4. Template          : kerangka beberapa halaman + jenis menu utama (bottom_nav)
 *   5. Layout            : halaman tambahan / pengganti halaman template
 *   6. Navigasi          : isi menu bawah (Beranda, Kursus, Kontak, Profil)
 *   7. Publikasi         : semua di atas dibekukan jadi satu snapshot (v1) untuk Flutter
 *
 * Aman dijalankan berulang: bila aplikasi "rinova-demo" sudah ada, dilewati.
 * Tidak menyentuh aplikasi lain (misalnya "kodingin").
 */
class RinovaMobileDemoSeeder extends Seeder
{
    public const APP_KEY = 'rinova-demo';

    public function run(): void
    {
        // 0. Katalog Komponen. Isinya dari kode (App\Support\ComponentCatalog), bukan diketik admin.
        //    Admin hanya bisa melihat dan menonaktifkan komponen. Template sistem ikut disiapkan.
        $this->call([ComponentDefinitionSeeder::class, SystemTemplateSeeder::class]);

        if (Application::withTrashed()->where('key', self::APP_KEY)->exists()) {
            $this->command?->info('Aplikasi contoh "' . self::APP_KEY . '" sudah ada, dilewati.');

            return;
        }

        $userId = rescue(fn () => User::role('superadmin')->value('id'), null, false);
        $brand = Rinova::brandData();

        // Semua dalam satu transaksi: bila satu langkah gagal, tidak ada sisa setengah jadi.
        [$app, $publication] = DB::transaction(function () use ($userId, $brand) {
            // 1. APLIKASI ---------------------------------------------------------------
            //    Otomatis membuat 2 baris konfigurasi platform: mobile dan web.
            $app = app(ApplicationService::class)->create([
                'key'         => self::APP_KEY,
                'name'        => 'RINOVA Demo',
                'mobile_name' => $brand['name'] ?: 'RINOVA',
                'web_name'    => 'RINOVA Demo Web',
                'short_name'  => 'RINOVA',
                'tagline'     => 'Contoh aplikasi dari seeder',
                'description' => 'Aplikasi contoh untuk mempelajari menu Aplikasi Mobile. Boleh dihapus.',
                'app_version' => '1.0.0',
                'status'      => RecordStatus::Active,
            ]);

            // 2. DATA SOURCE ------------------------------------------------------------
            //    Komponen tidak boleh memanggil URL sembarangan. Ia hanya menyebut "key"
            //    data source, dan endpoint-nya harus terdaftar di DataEndpointRegistry.
            $sources = app(DataSourceService::class);
            foreach ([
                ['banners', 'Banner aktif', '/api/v1/data/banners', 'GET', false, 300],
                ['courses', 'Daftar kursus', '/api/v1/data/courses', 'GET', false, 300],
                ['faqs', 'FAQ', '/api/v1/data/faqs', 'GET', false, 3600],
                ['my-summary', 'Ringkasan akun saya', '/api/v1/data/my-summary', 'GET', true, null],
                ['contact', 'Kirim pesan kontak', '/api/v1/data/contact', 'POST', false, null],
            ] as [$key, $name, $endpoint, $method, $auth, $ttl]) {
                $sources->create($app, [
                    'key' => $key, 'name' => $name, 'kind' => 'internal_api', 'endpoint' => $endpoint,
                    'method' => $method, 'params_schema' => null, 'requires_auth' => $auth,
                    'cache_ttl' => $ttl, 'status' => RecordStatus::Active,
                ]);
            }

            // 3. TEMA -------------------------------------------------------------------
            //    Tema pertama otomatis jadi default platform mobile. Warna utama diambil
            //    dari Branding RINOVA (Pengaturan > Branding), sisanya nilai bawaan.
            $themes = app(ThemeService::class);
            $theme = $themes->create($app, ['platform' => 'mobile', 'key' => 'rinova-light', 'name' => 'RINOVA Terang'], $userId);
            $tokens = ThemeTokenSchema::defaults();
            $tokens['light']['colors']['primary'] = $brand['colors']['primary'];
            $tokens['light']['colors']['button'] = $brand['colors']['primary'];
            $tokens['light']['colors']['app_bar'] = $brand['colors']['primary'];
            $tokens['light']['colors']['secondary'] = $brand['colors']['secondary'];
            $tokens['typography']['font_family'] = 'Poppins';
            $tokens['radius']['md'] = 12;
            $theme->currentVersion->update(['tokens' => ThemeTokenSchema::normalize($tokens), 'change_note' => 'Warna dari Branding RINOVA']);
            $themes->freeze($theme->fresh()); // "Bekukan": draft jadi versi tetap yang boleh dipublikasikan

            // 4. TEMPLATE ---------------------------------------------------------------
            //    Kerangka halaman. navigation_config.primary = bottom_nav artinya
            //    aplikasi memakai menu bawah. Halaman wajib: home.
            $templates = app(TemplateService::class);
            $template = $templates->create($app, [
                'platform' => 'mobile', 'key' => 'rinova-mobile', 'name' => 'RINOVA Mobile',
                'description' => 'Beranda, profil, dan FAQ.',
            ], $userId);
            $template->currentVersion->update([
                'layout_config'     => ['pages' => [
                    'home'    => ['root' => $this->homePage()],
                    'profile' => ['root' => $this->profilePage()],
                    'faq'     => ['root' => $this->faqPage()],
                ]],
                'theme_config'      => ['default_mode' => 'light'],
                'navigation_config' => ['primary' => 'bottom_nav', 'secondary' => null],
                'change_note'       => 'Template contoh dari seeder',
            ]);
            $templates->freeze($app, $template->fresh());
            $templates->activate($app, $template->fresh()); // tombol "Pakai" di halaman Template

            // 5. LAYOUT -----------------------------------------------------------------
            //    Halaman yang dibuat terpisah dari template (lewat Layout Builder).
            //    Bila page_key sama dengan halaman template, layout MENIMPA halaman itu.
            $layouts = app(LayoutService::class);
            foreach ([
                ['courses', 'Daftar Kursus', $this->coursesPage()],
                ['contact', 'Kontak', $this->contactPage()],
            ] as [$pageKey, $name, $root]) {
                $layout = $layouts->create($app, ['platform' => 'mobile', 'page_key' => $pageKey, 'name' => $name], ['root' => $root], $userId);
                $layouts->freeze($app, AppLayout::find($layout->id));
            }

            // 6. NAVIGASI ---------------------------------------------------------------
            //    Isi menu bawah. Maksimal 5 item, ikon wajib, target = page_key.
            $nav = app(NavigationService::class);
            $menu = $nav->create($app, 'bottom_nav', 'Menu Bawah', 'active');
            $menu = $menu->fresh();
            $nav->update($menu, 'Menu Bawah', 'active', [
                ['id' => 'nav_home', 'label' => 'Beranda', 'icon' => 'home', 'type' => 'page', 'value' => 'home', 'visible' => true, 'level' => 0],
                ['id' => 'nav_courses', 'label' => 'Kursus', 'icon' => 'book', 'type' => 'page', 'value' => 'courses', 'visible' => true, 'level' => 0],
                ['id' => 'nav_contact', 'label' => 'Kontak', 'icon' => 'mail', 'type' => 'page', 'value' => 'contact', 'visible' => true, 'level' => 0],
                ['id' => 'nav_profile', 'label' => 'Profil', 'icon' => 'user', 'type' => 'page', 'value' => 'profile', 'visible' => true, 'level' => 0],
            ], $nav->lockFor($menu));

            // 7. PUBLIKASI --------------------------------------------------------------
            //    Gabungkan tema + template + layout + navigasi + data source jadi satu snapshot.
            //    Sebelum dipublikasikan, Flutter belum melihat perubahan apa pun.
            $publication = app(PublicationService::class)->publish($app->fresh(), 'mobile', 'Publikasi pertama dari seeder', $userId);

            return [$app, $publication];
        });

        app(PublicConfigService::class)->forget(self::APP_KEY);

        $this->command?->info('Aplikasi contoh "' . self::APP_KEY . '" dibuat dan dipublikasikan (mobile v' . $publication->version_number . ').');
        $this->command?->line('Coba: ' . rtrim((string) config('app.url'), '/') . '/api/v1/app/' . self::APP_KEY . '/mobile/config');
    }

    // ===================================================================== isi halaman
    // Setiap node: id unik (huruf kecil/angka/_), type = key komponen, props = pengaturannya,
    // children = isi (hanya untuk komponen wadah: column, row, grid, container).

    private function homePage(): array
    {
        return $this->n('home_root', 'column', ['gap' => 16], [
            $this->n('home_header', 'welcome_header', ['title' => 'Halo', 'subtitle' => 'Mau belajar apa hari ini?', 'show_avatar' => true, 'greeting_mode' => 'time_based', 'background_style' => 'gradient']),
            $this->n('home_search', 'search_bar', ['placeholder' => 'Cari kursus...', 'target_page_key' => 'courses']),
            // Banner mengambil data dari data source "banners" (menu Banner di admin).
            $this->n('home_banner', 'image_banner', ['data_source' => 'banners', 'height' => 160, 'autoplay' => true, 'interval_seconds' => 5]),
            $this->n('home_quick', 'quick_menu', ['title' => 'Menu Cepat', 'columns' => 4, 'items' => [
                ['label' => 'Kursus', 'icon' => 'book', 'page_key' => 'courses'],
                ['label' => 'FAQ', 'icon' => 'help', 'page_key' => 'faq'],
                ['label' => 'Kontak', 'icon' => 'mail', 'page_key' => 'contact'],
                ['label' => 'Profil', 'icon' => 'user', 'page_key' => 'profile'],
            ]]),
            // Angka diambil dari field data source "my-summary" (perlu login).
            $this->n('home_stats', 'grid', ['columns' => 2, 'gap' => 12], [
                $this->n('stat_courses', 'stat_card', ['title' => 'Kursus saya', 'data_source' => 'my-summary', 'value_field' => 'enrolled_courses', 'icon' => 'book']),
                $this->n('stat_notif', 'stat_card', ['title' => 'Notifikasi', 'data_source' => 'my-summary', 'value_field' => 'unread_notifications', 'icon' => 'bell']),
            ]),
            $this->n('home_latest', 'activity_list', ['title' => 'Kursus terbaru', 'data_source' => 'courses', 'title_field' => 'title', 'subtitle_field' => 'category', 'time_field' => 'created_at', 'max_items' => 5, 'empty_text' => 'Belum ada kursus']),
        ], $this->pad(16));
    }

    private function profilePage(): array
    {
        return $this->n('profile_root', 'column', ['gap' => 12], [
            $this->n('profile_card', 'profile_card', ['show_avatar' => true, 'show_email' => true, 'show_edit_button' => false]),
            $this->n('profile_faq', 'button', ['label' => 'Bantuan (FAQ)', 'variant' => 'outlined', 'icon' => 'help', 'action_type' => 'page', 'page_key' => 'faq', 'full_width' => true]),
            $this->n('profile_web', 'button', ['label' => 'Buka situs', 'variant' => 'text', 'action_type' => 'url', 'url' => 'https://kodinginyuk.my.id', 'full_width' => true]),
        ], $this->pad(16));
    }

    private function faqPage(): array
    {
        return $this->n('faq_root', 'column', ['gap' => 12], [
            $this->n('faq_title', 'text', ['content' => 'Pertanyaan yang sering diajukan', 'style' => 'heading']),
            $this->n('faq_list', 'activity_list', ['data_source' => 'faqs', 'title_field' => 'question', 'subtitle_field' => 'answer', 'max_items' => 20, 'show_icon' => false, 'empty_text' => 'Belum ada FAQ']),
        ], $this->pad(16));
    }

    private function coursesPage(): array
    {
        return $this->n('courses_root', 'column', ['gap' => 12], [
            $this->n('courses_title', 'text', ['content' => 'Semua Kursus', 'style' => 'heading']),
            $this->n('courses_table', 'data_table', ['data_source' => 'courses', 'page_size' => 10, 'show_search' => true, 'columns' => [
                ['field' => 'title', 'label' => 'Judul', 'align' => 'left'],
                ['field' => 'level', 'label' => 'Level', 'align' => 'center'],
                ['field' => 'duration', 'label' => 'Durasi', 'align' => 'right'],
            ]]),
            $this->n('courses_back', 'button', ['label' => 'Kembali ke Beranda', 'variant' => 'outlined', 'action_type' => 'page', 'page_key' => 'home', 'full_width' => true]),
        ], $this->pad(16));
    }

    private function contactPage(): array
    {
        return $this->n('contact_root', 'column', ['gap' => 12], [
            $this->n('contact_title', 'text', ['content' => 'Hubungi kami', 'style' => 'heading']),
            $this->n('contact_intro', 'text', ['content' => 'Pesan masuk ke menu Pesan Masuk di admin.', 'style' => 'caption']),
            // Form mengirim ke data source bermetode POST.
            $this->n('contact_form', 'form_block', ['submit_label' => 'Kirim', 'submit_data_source' => 'contact', 'fields' => [
                ['name' => 'name', 'label' => 'Nama', 'input_type' => 'text', 'required' => true],
                ['name' => 'email', 'label' => 'Email', 'input_type' => 'email', 'required' => true],
                ['name' => 'subject', 'label' => 'Judul', 'input_type' => 'text', 'required' => true],
                ['name' => 'message', 'label' => 'Pesan', 'input_type' => 'textarea', 'required' => true],
            ]]),
        ], $this->pad(16));
    }

    private function n(string $id, string $type, array $props = [], array $children = [], array $style = []): array
    {
        $node = ['id' => $id, 'type' => $type];
        if ($props !== []) {
            $node['props'] = $props;
        }
        if ($style !== []) {
            $node['style'] = $style;
        }
        if ($children !== []) {
            $node['children'] = $children;
        }

        return $node;
    }

    private function pad(int $v): array
    {
        return ['padding' => ['top' => $v, 'right' => $v, 'bottom' => $v, 'left' => $v]];
    }
}