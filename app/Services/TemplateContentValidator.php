<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\Application;
use App\Support\LayoutSchema;
use App\Support\NavigationSchema;

/**
 * Memvalidasi isi satu versi template: layout_config, theme_config, navigation_config.
 * Sekaligus menghitung daftar komponen yang dipakai (supported_components).
 */
class TemplateContentValidator
{
    public function __construct(private readonly LayoutValidator $layouts) {}

    /** Konteks validasi milik satu aplikasi: data source aktif dan asset yang dimiliki. */
    public function contextFor(Application $application): array
    {
        return [
            'data_sources' => $application->dataSources()
                ->where('status', RecordStatus::Active->value)
                ->pluck('method', 'key')
                ->all(),
            'asset_ids' => $application->assets()
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all(),
        ];
    }

    /**
     * @param  array<string,mixed> $context kosong = hanya cek bentuk (dipakai template sistem)
     * @return array{valid: bool, errors: array<string,string[]>, supported_components: string[], content: array}
     */
    public function validate(mixed $layoutConfig, mixed $themeConfig, mixed $navigationConfig, string $platform, array $context = []): array
    {
        $errors     = ['layout_config' => [], 'theme_config' => [], 'navigation_config' => []];
        $components = [];

        $this->checkLayout($layoutConfig, $platform, $context, $errors['layout_config'], $components);
        $theme      = $this->checkTheme($themeConfig, $errors['theme_config']);
        $navigation = $this->checkNavigation($navigationConfig, $platform, $errors['navigation_config']);

        $errors    = array_filter($errors);
        $supported = array_keys($components);
        sort($supported);

        return [
            'valid'                => $errors === [],
            'errors'               => $errors,
            'supported_components' => $supported,
            'content'              => [
                'layout_config'     => $layoutConfig,
                'theme_config'      => $theme,
                'navigation_config' => $navigation,
            ],
        ];
    }

    private function checkLayout(mixed $config, string $platform, array $context, array &$errors, array &$components): void
    {
        if (! $this->isObject($config)) {
            $errors[] = 'Harus berupa objek, contoh: {"pages": {"home": {"root": {...}}}}.';

            return;
        }

        foreach (array_keys($config) as $key) {
            if ($key !== 'pages') {
                $errors[] = "{$key}: Properti tidak dikenal.";
            }
        }

        $pages = $config['pages'] ?? null;

        if (! $this->isObject($pages) || $pages === []) {
            $errors[] = 'pages: Wajib berisi minimal satu halaman.';

            return;
        }

        if (count($pages) > LayoutSchema::MAX_PAGES) {
            $errors[] = 'pages: Maksimal ' . LayoutSchema::MAX_PAGES . ' halaman.';

            return;
        }

        if (! array_key_exists('home', $pages)) {
            $errors[] = "pages: Halaman 'home' wajib ada.";
        }

        foreach ($pages as $pageKey => $document) {
            if (! is_string($pageKey) || ! preg_match(NavigationSchema::PAGE_KEY_REGEX, $pageKey) || strlen($pageKey) > 64) {
                $errors[] = "pages.{$pageKey}: Page key tidak valid (huruf kecil, angka, - dan _).";

                continue;
            }

            $result = $this->layouts->validate($document, $platform, $context);

            foreach ($result['errors'] as $path => $message) {
                $errors[] = "pages.{$pageKey}.{$path}: {$message}";
            }

            foreach ($result['components'] as $component) {
                $components[$component] = true;
            }
        }
    }

    private function checkTheme(mixed $config, array &$errors): array
    {
        if (! $this->isObject($config)) {
            $errors[] = 'Harus berupa objek, contoh: {"default_mode": "system"}.';

            return [];
        }

        foreach (array_keys($config) as $key) {
            if ($key !== 'default_mode') {
                $errors[] = "{$key}: Properti tidak dikenal.";
            }
        }

        $mode = $config['default_mode'] ?? null;

        if (! in_array($mode, ['light', 'dark', 'system'], true)) {
            $errors[] = 'default_mode: Harus light, dark, atau system.';
        }

        return ['default_mode' => $mode];
    }

    private function checkNavigation(mixed $config, string $platform, array &$errors): array
    {
        if (! $this->isObject($config)) {
            $errors[] = 'Harus berupa objek, contoh: {"primary": "bottom_nav", "secondary": null}.';

            return [];
        }

        $allowed = array_keys(array_filter(NavigationSchema::MENUS, fn($menu) => $menu['platform'] === $platform));
        $list    = implode(', ', $allowed);

        foreach (array_keys($config) as $key) {
            if (! in_array($key, ['primary', 'secondary'], true)) {
                $errors[] = "{$key}: Properti tidak dikenal.";
            }
        }

        $primary   = $config['primary'] ?? null;
        $secondary = $config['secondary'] ?? null;

        if (! in_array($primary, $allowed, true)) {
            $errors[] = "primary: Harus salah satu dari: {$list}.";
        }

        if ($secondary !== null) {
            if (! in_array($secondary, $allowed, true)) {
                $errors[] = "secondary: Harus null atau salah satu dari: {$list}.";
            } elseif ($secondary === $primary) {
                $errors[] = 'secondary: Tidak boleh sama dengan primary.';
            }
        }

        return ['primary' => $primary, 'secondary' => $secondary];
    }

    private function isObject(mixed $value): bool
    {
        return is_array($value) && ($value === [] || ! array_is_list($value));
    }
}
