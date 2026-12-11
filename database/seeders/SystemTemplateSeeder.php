<?php

namespace Database\Seeders;

use App\Enums\VersionStatus;
use App\Models\AppTemplate;
use App\Services\TemplateContentValidator;
use App\Support\LayoutSchema;
use Illuminate\Database\Seeder;
use RuntimeException;

class SystemTemplateSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang kali: template yang sudah punya versi tidak ditimpa.
     * Isinya statis (tanpa data source dan asset) karena keduanya milik masing-masing aplikasi.
     */
    public function run(): void
    {
        $this->call(ComponentDefinitionSeeder::class);

        $validator = app(TemplateContentValidator::class);

        foreach ($this->templates() as $def) {
            $template = AppTemplate::firstOrCreate(
                ['application_id' => null, 'platform' => $def['platform'], 'key' => $def['key']],
                ['name' => $def['name'], 'description' => $def['description'], 'is_system' => true, 'status' => 'active']
            );

            if ($template->versions()->exists()) {
                continue;
            }

            $content = $def['content'];

            $check = $validator->validate(
                $content['layout_config'],
                $content['theme_config'],
                $content['navigation_config'],
                $def['platform']
            );

            if (! $check['valid']) {
                throw new RuntimeException("Template {$def['key']} tidak valid: " . json_encode($check['errors']));
            }

            $version = $template->versions()->create([
                'version_number'       => 1,
                'schema_version'       => LayoutSchema::SCHEMA_VERSION,
                'supported_components' => $check['supported_components'],
                'layout_config'        => $content['layout_config'],
                'theme_config'         => $content['theme_config'],
                'navigation_config'    => $content['navigation_config'],
                'status'               => VersionStatus::Published,
                'draft_slot'           => null,
                'change_note'          => 'Template bawaan',
                'published_at'         => now(),
            ]);

            $template->update(['current_version_id' => $version->id]);
        }
    }

    private function templates(): array
    {
        return [
            // ───────────── MOBILE ─────────────
            [
                'platform'    => 'mobile',
                'key'         => 'modern-dashboard',
                'name'        => 'Modern Dashboard',
                'description' => 'Sapaan, pencarian, kartu statistik, menu cepat, dan banner.',
                'content'     => [
                    'layout_config' => ['pages' => [
                        'home' => ['root' => $this->n('home_root', 'column', ['gap' => 12], [
                            $this->n('home_header', 'welcome_header', ['title' => 'Selamat datang', 'subtitle' => 'Ringkasan hari ini', 'show_avatar' => true, 'greeting_mode' => 'time_based', 'background_style' => 'gradient']),
                            $this->n('home_search', 'search_bar', ['placeholder' => 'Cari...']),
                            $this->n('home_stats', 'grid', ['columns' => 2, 'gap' => 12], [
                                $this->n('stat_total', 'stat_card', ['title' => 'Total']),
                                $this->n('stat_active', 'stat_card', ['title' => 'Aktif']),
                            ]),
                            $this->n('home_quick', 'quick_menu', ['title' => 'Menu Cepat', 'columns' => 4]),
                            $this->n('home_banner', 'image_banner', ['height' => 160]),
                        ], $this->pad(16))],
                        'profile' => $this->profilePage(),
                    ]],
                    'theme_config'      => ['default_mode' => 'system'],
                    'navigation_config' => ['primary' => 'bottom_nav', 'secondary' => null],
                ],
            ],
            [
                'platform'    => 'mobile',
                'key'         => 'minimalist-dashboard',
                'name'        => 'Minimalist Dashboard',
                'description' => 'Tampilan ringkas: judul, menu cepat, dan ruang lega.',
                'content'     => [
                    'layout_config' => ['pages' => [
                        'home' => ['root' => $this->n('home_root', 'column', ['gap' => 20], [
                            $this->n('home_title', 'text', ['content' => 'Beranda', 'style' => 'heading']),
                            $this->n('home_intro', 'text', ['content' => 'Pilih menu di bawah untuk memulai.', 'style' => 'body']),
                            $this->n('home_quick', 'quick_menu', ['columns' => 3]),
                            $this->n('home_space', 'spacer', ['height' => 24]),
                        ], $this->pad(20))],
                        'profile' => $this->profilePage(),
                    ]],
                    'theme_config'      => ['default_mode' => 'light'],
                    'navigation_config' => ['primary' => 'bottom_nav', 'secondary' => null],
                ],
            ],

            // ───────────── WEB ─────────────
            [
                'platform'    => 'web',
                'key'         => 'modern-admin',
                'name'        => 'Modern Admin',
                'description' => 'Sapaan dan empat kartu statistik (1, 2, atau 4 kolom sesuai lebar layar).',
                'content'     => [
                    'layout_config' => ['pages' => [
                        'home' => ['root' => $this->n('home_root', 'column', ['gap' => 16], [
                            $this->n('home_header', 'welcome_header', ['title' => 'Dashboard', 'subtitle' => 'Ringkasan aktivitas', 'show_avatar' => false]),
                            $this->n('home_stats', 'grid', ['columns' => 1, 'tablet_columns' => 2, 'desktop_columns' => 4, 'gap' => 16], [
                                $this->n('stat_one', 'stat_card', ['title' => 'Pengguna']),
                                $this->n('stat_two', 'stat_card', ['title' => 'Pesanan']),
                                $this->n('stat_three', 'stat_card', ['title' => 'Pendapatan']),
                                $this->n('stat_four', 'stat_card', ['title' => 'Kunjungan']),
                            ]),
                            $this->n('home_note', 'text', ['content' => 'Pasang data source pada kartu statistik melalui Layout Builder.', 'style' => 'caption']),
                        ], $this->pad(16), ['desktop' => ['style' => $this->pad(32)]])],
                        'profile' => $this->profilePage(),
                    ]],
                    'theme_config'      => ['default_mode' => 'system'],
                    'navigation_config' => ['primary' => 'sidebar', 'secondary' => null],
                ],
            ],
            [
                'platform'    => 'web',
                'key'         => 'analytics-dashboard',
                'name'        => 'Analytics Dashboard',
                'description' => 'Judul, tiga kartu statistik, dan ruang untuk grafik.',
                'content'     => [
                    'layout_config' => ['pages' => [
                        'home' => ['root' => $this->n('home_root', 'column', ['gap' => 16], [
                            $this->n('home_title', 'text', ['content' => 'Analitik', 'style' => 'heading']),
                            $this->n('home_stats', 'grid', ['columns' => 1, 'tablet_columns' => 3, 'desktop_columns' => 3, 'gap' => 16], [
                                $this->n('stat_visits', 'stat_card', ['title' => 'Kunjungan']),
                                $this->n('stat_conv', 'stat_card', ['title' => 'Konversi']),
                                $this->n('stat_rev', 'stat_card', ['title' => 'Pendapatan']),
                            ]),
                            $this->n('home_chart_note', 'text', ['content' => 'Tambahkan komponen grafik melalui Layout Builder setelah data source tersedia.', 'style' => 'caption']),
                        ], $this->pad(16))],
                        'profile' => $this->profilePage(),
                    ]],
                    'theme_config'      => ['default_mode' => 'light'],
                    'navigation_config' => ['primary' => 'header_menu', 'secondary' => 'sidebar'],
                ],
            ],
        ];
    }

    private function profilePage(): array
    {
        return ['root' => $this->n('profile_root', 'column', ['gap' => 12], [
            $this->n('profile_card', 'profile_card'),
            $this->n('profile_back', 'button', ['label' => 'Kembali ke Beranda', 'variant' => 'outlined', 'action_type' => 'page', 'page_key' => 'home', 'full_width' => true]),
        ], $this->pad(16))];
    }

    private function n(string $id, string $type, array $props = [], array $children = [], array $style = [], array $responsive = []): array
    {
        $node = ['id' => $id, 'type' => $type];

        if ($props !== []) {
            $node['props'] = $props;
        }
        if ($style !== []) {
            $node['style'] = $style;
        }
        if ($responsive !== []) {
            $node['responsive'] = $responsive;
        }
        if ($children !== []) {
            $node['children'] = $children;
        }

        return $node;
    }

    private function pad(int $value): array
    {
        return ['padding' => ['top' => $value, 'right' => $value, 'bottom' => $value, 'left' => $value]];
    }
}
