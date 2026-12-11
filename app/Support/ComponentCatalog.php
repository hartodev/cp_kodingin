<?php

namespace App\Support;

/**
 * Katalog komponen (sisi Laravel dari Component Registry).
 * Ini satu-satunya sumber definisi. ComponentDefinitionSeeder menyalinnya ke tabel
 * app_component_definitions. Setiap key HARUS punya padanan di Component Registry Flutter dan Web.
 */
final class ComponentCatalog
{
    public const SCHEMA_VERSION = 1;

    public static function all(): array
    {
        $both = ['mobile', 'web'];

        return [
            // ───────────── DISPLAY ─────────────
            self::component(
                'welcome_header',
                'Welcome Header',
                'Header sapaan di bagian atas halaman.',
                'display',
                $both,
                false,
                [
                    'title'            => self::text(80, 1),
                    'subtitle'         => self::text(120),
                    'show_avatar'      => self::boolean(),
                    'greeting_mode'    => self::pick(['none', 'time_based']),
                    'background_style' => self::pick(['solid', 'gradient']),
                ],
                ['title'],
                ['title' => 'Selamat datang', 'subtitle' => '', 'show_avatar' => true, 'greeting_mode' => 'none', 'background_style' => 'solid']
            ),

            self::component(
                'app_footer',
                'Footer',
                'Footer halaman dengan teks dan tautan https.',
                'display',
                $both,
                false,
                [
                    'text'  => self::text(160),
                    'links' => self::listOf(self::shape([
                        'label' => self::text(40, 1),
                        'url'   => self::fmt('url'),
                    ], ['label', 'url']), 0, 5),
                ],
                [],
                ['text' => '', 'links' => []]
            ),

            self::component(
                'stat_card',
                'Statistics Card',
                'Kartu angka ringkasan dari satu data source.',
                'display',
                $both,
                false,
                [
                    'title'        => self::text(40, 1),
                    'data_source'  => self::dataSource(),
                    'value_field'  => self::fmt('field', 40),
                    'icon'         => self::fmt('icon', 32),
                    'unit'         => self::text(16),
                    'accent_color' => self::fmt('color', 7),
                    'show_trend'   => self::boolean(),
                ],
                ['title'],
                ['title' => 'Total', 'value_field' => 'value', 'show_trend' => false]
            ),

            self::component(
                'chart_widget',
                'Chart',
                'Grafik garis, batang, pie, atau donat dari data source.',
                'display',
                $both,
                false,
                [
                    'title'       => self::text(60),
                    'chart_type'  => self::pick(['line', 'bar', 'pie', 'doughnut']),
                    'data_source' => self::dataSource(),
                    'label_field' => self::fmt('field', 40),
                    'value_field' => self::fmt('field', 40),
                    'height'      => self::integer(120, 480),
                    'show_legend' => self::boolean(),
                ],
                ['chart_type', 'data_source', 'label_field', 'value_field'],
                ['title' => '', 'chart_type' => 'bar', 'label_field' => 'label', 'value_field' => 'value', 'height' => 240, 'show_legend' => true]
            ),

            self::component(
                'data_table',
                'Table',
                'Tabel data dengan kolom yang dipilih admin.',
                'display',
                $both,
                false,
                [
                    'title'       => self::text(60),
                    'data_source' => self::dataSource(),
                    'columns'     => self::listOf(self::shape([
                        'field' => self::fmt('field', 40),
                        'label' => self::text(40, 1),
                        'align' => self::pick(['left', 'center', 'right']),
                    ], ['field', 'label']), 1, 12),
                    'page_size'   => self::integer(5, 100),
                    'show_search' => self::boolean(),
                ],
                ['data_source', 'columns'],
                ['title' => '', 'columns' => [], 'page_size' => 10, 'show_search' => false]
            ),

            self::component(
                'image_banner',
                'Banner',
                'Banner gambar (satu atau beberapa asset) atau dari data source.',
                'display',
                $both,
                false,
                [
                    'asset_ids'        => self::listOf(self::assetId(), 0, 10),
                    'data_source'      => self::dataSource(),
                    'height'           => self::integer(80, 400),
                    'fit'              => self::pick(['cover', 'contain']),
                    'autoplay'         => self::boolean(),
                    'interval_seconds' => self::integer(2, 30),
                    'link_page_key'    => self::fmt('page_key', 64),
                ],
                [],
                ['asset_ids' => [], 'height' => 160, 'fit' => 'cover', 'autoplay' => false, 'interval_seconds' => 5]
            ),

            self::component(
                'profile_card',
                'Profile Card',
                'Kartu profil pengguna yang sedang login.',
                'display',
                $both,
                false,
                [
                    'show_avatar'      => self::boolean(),
                    'show_email'       => self::boolean(),
                    'show_edit_button' => self::boolean(),
                    'edit_page_key'    => self::fmt('page_key', 64),
                ],
                [],
                ['show_avatar' => true, 'show_email' => true, 'show_edit_button' => true, 'edit_page_key' => 'profile']
            ),

            self::component(
                'activity_list',
                'Activity List',
                'Daftar aktivitas terbaru dari data source.',
                'display',
                $both,
                false,
                [
                    'title'          => self::text(60),
                    'data_source'    => self::dataSource(),
                    'title_field'    => self::fmt('field', 40),
                    'subtitle_field' => self::fmt('field', 40),
                    'time_field'     => self::fmt('field', 40),
                    'max_items'      => self::integer(1, 50),
                    'show_icon'      => self::boolean(),
                    'empty_text'     => self::text(80),
                ],
                ['data_source', 'title_field'],
                ['title' => 'Aktivitas Terbaru', 'title_field' => 'title', 'max_items' => 5, 'show_icon' => true, 'empty_text' => 'Belum ada aktivitas']
            ),

            self::component(
                'image',
                'Image',
                'Satu gambar dari asset aplikasi.',
                'display',
                $both,
                false,
                [
                    'asset_id' => self::assetId(),
                    'fit'      => self::pick(['cover', 'contain', 'fill']),
                    'height'   => self::integer(40, 800),
                    'radius'   => self::integer(0, 64),
                    'alt_text' => self::text(120),
                ],
                ['asset_id'],
                ['fit' => 'cover', 'radius' => 0]
            ),

            self::component(
                'text',
                'Text',
                'Teks biasa (tanpa HTML).',
                'display',
                $both,
                false,
                [
                    'content'   => self::text(2000, 1),
                    'style'     => self::pick(['heading', 'subheading', 'body', 'caption']),
                    'align'     => self::pick(['left', 'center', 'right']),
                    'color'     => self::fmt('color', 7),
                    'bold'      => self::boolean(),
                    'max_lines' => self::integer(1, 20),
                ],
                ['content'],
                ['content' => 'Teks', 'style' => 'body', 'align' => 'left', 'bold' => false]
            ),

            // ───────────── INPUT ─────────────
            self::component(
                'search_bar',
                'Search Bar',
                'Kolom pencarian.',
                'input',
                $both,
                false,
                [
                    'placeholder'     => self::text(60),
                    'target_page_key' => self::fmt('page_key', 64),
                    'show_filter'     => self::boolean(),
                ],
                [],
                ['placeholder' => 'Cari...', 'show_filter' => false]
            ),

            self::component(
                'form_block',
                'Form',
                'Formulir sederhana yang dikirim ke data source bermetode POST.',
                'input',
                $both,
                false,
                [
                    'title'              => self::text(60),
                    'submit_label'       => self::text(30, 1),
                    'submit_data_source' => self::dataSource('POST'),
                    'fields'             => self::listOf(self::shape([
                        'name'        => self::fmt('field', 40),
                        'label'       => self::text(40, 1),
                        'input_type'  => self::pick(['text', 'email', 'number', 'textarea', 'checkbox']),
                        'required'    => self::boolean(),
                        'placeholder' => self::text(60),
                    ], ['name', 'label', 'input_type']), 1, 20),
                ],
                ['submit_data_source', 'fields'],
                ['title' => '', 'submit_label' => 'Kirim', 'fields' => []]
            ),

            self::component(
                'button',
                'Button',
                'Tombol yang membuka halaman atau tautan https.',
                'input',
                $both,
                false,
                [
                    'label'      => self::text(40, 1),
                    'variant'    => self::pick(['filled', 'outlined', 'text']),
                    'icon'       => self::fmt('icon', 32),
                    'action_type' => self::pick(['page', 'url']),
                    'page_key'   => self::fmt('page_key', 64),
                    'url'        => self::fmt('url'),
                    'full_width' => self::boolean(),
                ],
                ['label', 'action_type'],
                ['label' => 'Tombol', 'variant' => 'filled', 'action_type' => 'page', 'full_width' => false],
                [
                    ['field' => 'page_key', 'when' => ['action_type' => 'page']],
                    ['field' => 'url', 'when' => ['action_type' => 'url']],
                ]
            ),

            // ───────────── NAVIGATION ─────────────
            self::component(
                'sidebar_menu',
                'Sidebar',
                'Sidebar Web. Isi menu diambil dari menu navigasi jenis sidebar.',
                'navigation',
                ['web'],
                false,
                [
                    'collapsible' => self::boolean(),
                    'show_icons'  => self::boolean(),
                    'width'       => self::integer(200, 360),
                ],
                [],
                ['collapsible' => true, 'show_icons' => true, 'width' => 260]
            ),

            self::component(
                'bottom_navigation',
                'Bottom Navigation',
                'Navigasi bawah Mobile. Isi menu diambil dari menu navigasi jenis bottom_nav.',
                'navigation',
                ['mobile'],
                false,
                [
                    'show_labels' => self::boolean(),
                    'style'       => self::pick(['fixed', 'floating']),
                ],
                [],
                ['show_labels' => true, 'style' => 'fixed']
            ),

            self::component(
                'quick_menu',
                'Quick Menu',
                'Kumpulan pintasan ke halaman.',
                'navigation',
                $both,
                false,
                [
                    'title'   => self::text(60),
                    'columns' => self::integer(2, 6),
                    'items'   => self::listOf(self::shape([
                        'label'    => self::text(24, 1),
                        'icon'     => self::fmt('icon', 32),
                        'page_key' => self::fmt('page_key', 64),
                    ], ['label', 'icon', 'page_key']), 1, 12),
                ],
                ['items'],
                [
                    'title'   => '',
                    'columns' => 4,
                    'items'   => [
                        ['label' => 'Beranda', 'icon' => 'home', 'page_key' => 'home'],
                        ['label' => 'Profil', 'icon' => 'user', 'page_key' => 'profile'],
                    ],
                ]
            ),

            // ───────────── LAYOUT (container) ─────────────
            self::component(
                'container',
                'Container',
                'Kotak pembungkus komponen lain.',
                'layout',
                $both,
                true,
                [
                    'scrollable' => self::boolean(),
                    'clip'       => self::boolean(),
                ],
                [],
                ['scrollable' => false, 'clip' => false]
            ),

            self::component(
                'grid',
                'Grid',
                'Susunan kolom rata. Jumlah kolom bisa berbeda per ukuran layar.',
                'layout',
                $both,
                true,
                [
                    'columns'         => self::integer(1, 6),
                    'tablet_columns'  => self::integer(1, 8),
                    'desktop_columns' => self::integer(1, 12),
                    'gap'             => self::integer(0, 48),
                ],
                [],
                ['columns' => 2, 'gap' => 12]
            ),

            self::component(
                'column',
                'Column',
                'Susunan vertikal.',
                'layout',
                $both,
                true,
                [
                    'gap'        => self::integer(0, 48),
                    'main_axis'  => self::pick(['start', 'center', 'end', 'space_between', 'space_around']),
                    'cross_axis' => self::pick(['start', 'center', 'end', 'stretch']),
                ],
                [],
                ['gap' => 8, 'main_axis' => 'start', 'cross_axis' => 'stretch']
            ),

            self::component(
                'row',
                'Row',
                'Susunan horizontal.',
                'layout',
                $both,
                true,
                [
                    'gap'        => self::integer(0, 48),
                    'main_axis'  => self::pick(['start', 'center', 'end', 'space_between', 'space_around']),
                    'cross_axis' => self::pick(['start', 'center', 'end', 'stretch']),
                    'wrap'       => self::boolean(),
                ],
                [],
                ['gap' => 8, 'main_axis' => 'start', 'cross_axis' => 'center', 'wrap' => false]
            ),

            self::component(
                'spacer',
                'Spacer',
                'Jarak kosong.',
                'layout',
                $both,
                false,
                ['height' => self::integer(0, 200)],
                [],
                ['height' => 16]
            ),
        ];
    }

    // ───────────── builder kecil agar definisi di atas ringkas ─────────────

    private static function component(
        string $key,
        string $name,
        string $description,
        string $category,
        array $platforms,
        bool $container,
        array $properties,
        array $required,
        array $defaults,
        array $requiredIf = []
    ): array {
        $schema = ['properties' => $properties, 'required' => $required];

        if ($requiredIf !== []) {
            $schema['required_if'] = $requiredIf;
        }

        return [
            'key'               => $key,
            'name'              => $name,
            'description'       => $description,
            'category'          => $category,
            'platforms'         => $platforms,
            'is_container'      => $container,
            'schema_version'    => self::SCHEMA_VERSION,
            'properties_schema' => $schema,
            'default_config'    => $defaults,
        ];
    }

    private static function text(int $max, int $min = 0): array
    {
        return ['type' => 'string', 'minLength' => $min, 'maxLength' => $max];
    }

    private static function pick(array $values): array
    {
        return ['type' => 'string', 'enum' => $values];
    }

    private static function fmt(string $format, int $max = 255): array
    {
        return ['type' => 'string', 'format' => $format, 'maxLength' => $max];
    }

    private static function integer(int $min, int $max): array
    {
        return ['type' => 'integer', 'minimum' => $min, 'maximum' => $max];
    }

    private static function boolean(): array
    {
        return ['type' => 'boolean'];
    }

    private static function assetId(): array
    {
        return ['type' => 'integer', 'format' => 'asset_id', 'minimum' => 1];
    }

    private static function dataSource(string $method = 'GET'): array
    {
        return ['type' => 'string', 'format' => 'data_source', 'method' => $method, 'maxLength' => 64];
    }

    private static function listOf(array $item, int $min, int $max): array
    {
        return ['type' => 'array', 'minItems' => $min, 'maxItems' => $max, 'items' => $item];
    }

    private static function shape(array $properties, array $required): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => $required];
    }
}
