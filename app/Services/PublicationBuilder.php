<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\VersionStatus;
use App\Models\AppComponentDefinition;
use App\Models\AppTemplate;
use App\Models\AppTemplateVersion;
use App\Models\AppTheme;
use App\Models\AppThemeVersion;
use App\Models\Application;
use App\Support\LayoutSchema;
use App\Support\NativePages;
use App\Support\SchemaValueCollector;
use App\Support\ThemeTokenSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Membangun snapshot konfigurasi final satu aplikasi pada satu platform, sekaligus memvalidasinya
 * lintas modul. Tidak menulis apa pun ke database.
 */
class PublicationBuilder
{
    public const SNAPSHOT_VERSION = 1;

    private const MAX_ISSUES_PER_PAGE = 15;

    public function __construct(
        private readonly LayoutValidator $layouts,
        private readonly ComponentRegistry $registry,
        private readonly TemplateContentValidator $context
    ) {}

    /**
     * @return array{
     *   errors: array<int, array{section:string, message:string}>,
     *   warnings: array<int, array{section:string, message:string}>,
     *   snapshot: array|null, hash: string|null, refs: array|null, summary: array|null
     * }
     */
    public function build(Application $application, string $platform): array
    {
        $errors   = [];
        $warnings = [];

        if ($application->status !== RecordStatus::Active) {
            $errors[] = $this->issue('Aplikasi', 'Aplikasi berstatus inactive. Aktifkan aplikasi terlebih dahulu.');
        }

        $config          = $application->platformConfigs()->where('platform', $platform)->first();
        $templateVersion = $this->resolveTemplate($application, $platform, $config?->template, $errors, $warnings);
        $themeVersion    = $this->resolveTheme($application, $platform, $config?->theme, $errors, $warnings);

        if ($templateVersion === null || $themeVersion === null) {
            return $this->failed($errors, $warnings);
        }

        $template    = $config->template;
        $theme       = $config->theme;
        $context     = $this->context->contextFor($application);
        $definitions = AppComponentDefinition::query()->get()->keyBy('key');

        // ------------- halaman: template, lalu ditimpa layout -------------
        $pages = [];

        foreach (($templateVersion->layout_config['pages'] ?? []) as $key => $document) {
            $pages[(string) $key] = ['source' => 'template', 'version' => null, 'document' => $document];
        }

        $layoutVersionIds = [];

        $layouts = $application->layouts()
            ->where('platform', $platform)
            ->where('status', RecordStatus::Active->value)
            ->orderBy('page_key')
            ->get();

        foreach ($layouts as $layout) {
            $version = $this->latestFrozen($layout->versions());

            if ($version === null) {
                $warnings[] = $this->issue("Layout {$layout->page_key}", 'Belum memiliki versi beku, dilewati. Halaman memakai isi template jika ada.');

                continue;
            }

            if ($version->schema_version > LayoutSchema::SCHEMA_VERSION) {
                $errors[] = $this->issue("Layout {$layout->page_key}", "Versi skema {$version->schema_version} lebih baru dari yang didukung.");

                continue;
            }

            $draft = $this->draftOf($layout->versions());

            if ($draft !== null) {
                $warnings[] = $this->issue(
                    "Layout {$layout->page_key}",
                    "Memiliki draft v{$draft->version_number} yang belum dibekukan. Draft tidak ikut dipublikasikan (dipakai v{$version->version_number})."
                );
            }

            $pages[$layout->page_key] = ['source' => 'layout', 'version' => $version->version_number, 'document' => $version->structure];
            $layoutVersionIds[$layout->page_key] = $version->id;
        }

        ksort($pages, SORT_STRING);

        if (! isset($pages['home'])) {
            $errors[] = $this->issue('Halaman', "Halaman 'home' wajib ada. Tambahkan di template atau buat layout dengan page key 'home'.");
        }

        // ------------- validasi dan normalisasi tiap halaman -------------
        $found      = ['page_refs' => [], 'assets' => [], 'data_sources' => []];
        $used       = [];
        $normalized = [];

        foreach ($pages as $key => $entry) {
            $pageKey = (string) $key;
            $result  = $this->layouts->validate($entry['document'], $platform, $context);

            if ($result['errors'] !== []) {
                $shown = 0;

                foreach ($result['errors'] as $path => $message) {
                    if ($shown >= self::MAX_ISSUES_PER_PAGE) {
                        $errors[] = $this->issue("Halaman {$pageKey}", '... dan ' . (count($result['errors']) - self::MAX_ISSUES_PER_PAGE) . ' masalah lainnya.');
                        break;
                    }

                    $errors[] = $this->issue("Halaman {$pageKey}", "{$path}: {$message}");
                    $shown++;
                }

                continue;
            }

            foreach ($result['components'] as $component) {
                $used[$component] = true;
            }

            $normalized[$key] = $this->normalizeNode($entry['document']['root'], $definitions, $found, $pageKey);
        }

        foreach ($found['page_refs'] as $ref) {
            if (! isset($pages[$ref['target']]) && ! NativePages::exists($ref['target'])) {
                $errors[] = $this->issue(
                    "Halaman {$ref['page']}",
                    "Komponen #{$ref['node']} merujuk halaman '{$ref['target']}' yang tidak ada. " . NativePages::hint()
                );
            }
        }

        // ------------- navigasi -------------
        $navigation = [];
        $navConfig  = $templateVersion->navigation_config ?? [];

        foreach (['primary', 'secondary'] as $role) {
            $menuKey = $navConfig[$role] ?? null;

            if ($menuKey === null) {
                continue;
            }

            $menu = $application->navigationMenus()->where('platform', $platform)->where('key', $menuKey)->first();

            if ($menu === null || $menu->status !== RecordStatus::Active) {
                $message = "Menu navigasi '{$menuKey}' ({$role}) belum dibuat atau tidak aktif untuk platform {$platform}. Buat atau aktifkan di halaman Navigasi.";

                if ($role === 'primary') {
                    $errors[] = $this->issue('Navigasi', $message);
                } else {
                    $warnings[] = $this->issue('Navigasi', $message . ' Menu ini dilewati.');
                }

                continue;
            }

            foreach ($menu->items ?? [] as $item) {
                foreach (array_merge([$item], $item['children'] ?? []) as $entry) {
                    if (($entry['target']['type'] ?? null) !== 'page') {
                        continue;
                    }

                    $target = (string) ($entry['target']['value'] ?? '');

                    // Halaman boleh berupa layout/template, atau halaman bawaan aplikasi (courses, my-courses, ...).
                    if (! isset($pages[$target]) && ! NativePages::exists($target)) {
                        $errors[] = $this->issue(
                            'Navigasi',
                            "Menu '{$menuKey}': item \"" . ($entry['label'] ?? '?') . "\" menuju halaman '{$target}' yang tidak ada. " . NativePages::hint()
                        );
                    }
                }
            }

            $navigation[] = ['role' => $role, 'key' => $menu->key, 'name' => $menu->name, 'items' => $menu->items ?? []];
        }

        // ------------- branding -------------
        $branding = [];

        $brandRows = $application->brandings()
            ->whereIn('platform', [$platform, 'all'])
            ->with('asset')
            ->orderBy('slot')
            ->orderBy('platform')
            ->orderBy('sort_order')
            ->get();

        foreach ($brandRows as $row) {
            if ($row->asset === null) {
                $warnings[] = $this->issue('Branding', "Slot '{$row->slot}' merujuk asset yang sudah tidak ada, dilewati.");

                continue;
            }

            $branding[] = [
                'slot'       => $row->slot,
                'platform'   => $row->platform->value,
                'sort_order' => $row->sort_order,
                'asset_id'   => $row->asset_id,
            ];

            $found['assets'][$row->asset_id] = true;
        }

        $iconId = $application->icon?->id;

        if ($iconId !== null) {
            $found['assets'][$iconId] = true;
        }

        if (! collect($branding)->contains(fn($row) => $row['slot'] === 'logo')) {
            $warnings[] = $this->issue('Branding', "Logo belum dipasang untuk platform {$platform}.");
        }

        if ($platform === 'web' && ! collect($branding)->contains(fn($row) => $row['slot'] === 'favicon')) {
            $warnings[] = $this->issue('Branding', 'Favicon belum dipasang untuk platform web.');
        }

        if ($errors !== []) {
            return $this->failed($errors, $warnings);
        }

        // ------------- perakitan snapshot -------------
        $assets = $application->assets()
            ->whereIn('id', array_keys($found['assets']))
            ->orderBy('id')
            ->get()
            ->map(fn($asset) => [
                'id'        => $asset->id,
                'type'      => $asset->type,
                'disk'      => $asset->disk,
                'path'      => $asset->path,
                'mime_type' => $asset->mime_type,
                'width'     => $asset->width,
                'height'    => $asset->height,
            ])
            ->values()
            ->all();

        $dataSources = $application->dataSources()
            ->whereIn('key', array_map('strval', array_keys($found['data_sources'])))
            ->orderBy('key')
            ->get()
            ->map(fn($source) => [
                'key'           => $source->key,
                'endpoint'      => $source->endpoint,
                'method'        => $source->method,
                'params_schema' => $source->params_schema,
                'requires_auth' => $source->requires_auth,
                'cache_ttl'     => $source->cache_ttl,
            ])
            ->values()
            ->all();

        $componentKeys = array_map('strval', array_keys($used));
        sort($componentKeys);

        $components = array_map(fn($key) => [
            'key'            => $key,
            'schema_version' => $definitions->get($key)?->schema_version ?? 1,
        ], $componentKeys);

        $pageList = [];

        foreach ($pages as $key => $entry) {
            $pageList[] = [
                'key'     => (string) $key,
                'source'  => $entry['source'],
                'version' => $entry['version'],
                'root'    => $normalized[$key],
            ];
        }

        $name = $platform === 'mobile'
            ? ($application->mobile_name ?: $application->name)
            : ($application->web_name ?: $application->name);

        $snapshot = [
            'schema_version'    => self::SNAPSHOT_VERSION,
            'platform'          => $platform,
            'application'       => [
                'key'         => $application->key,
                'name'        => $name,
                'short_name'  => $application->short_name,
                'tagline'     => $application->tagline,
                'description' => $application->description,
                'version'     => $application->app_version,
            ],
            'branding'          => $branding,
            'app_icon_asset_id' => $iconId,
            'assets'            => $assets,
            'theme'             => [
                'key'            => $theme->key,
                'name'           => $theme->name,
                'version'        => $themeVersion->version_number,
                'schema_version' => $themeVersion->schema_version,
                'default_mode'   => $templateVersion->theme_config['default_mode'] ?? 'system',
                'tokens'         => ThemeTokenSchema::withDefaults($themeVersion->tokens ?? []),
            ],
            'template'          => [
                'key'            => $template->key,
                'name'           => $template->name,
                'version'        => $templateVersion->version_number,
                'schema_version' => $templateVersion->schema_version,
            ],
            'navigation'        => $navigation,
            'pages'             => $pageList,
            'components'        => $components,
            'data_sources'      => $dataSources,
        ];

        return [
            'errors'   => [],
            'warnings' => $warnings,
            'snapshot' => $snapshot,
            'hash'     => $this->hash($snapshot),
            'refs'     => [
                'template_version_id' => $templateVersion->id,
                'theme_version_id'    => $themeVersion->id,
                'layout_version_ids'  => $layoutVersionIds,
            ],
            'summary'  => self::summarize($snapshot),
        ];
    }

    /** SHA-256 dari bentuk kanonik snapshot (urutan kunci tidak berpengaruh). */
    public function hash(array $snapshot): string
    {
        return hash('sha256', json_encode(
            $this->canonical($snapshot),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));
    }

    /** Ringkasan teks untuk halaman admin. */
    public static function summarize(array $snapshot): array
    {
        $pages = collect($snapshot['pages'] ?? [])
            ->map(fn($page) => $page['key'] . ' (' . ($page['source'] === 'layout' ? 'layout v' . $page['version'] : 'template') . ')')
            ->all();

        $navigation = collect($snapshot['navigation'] ?? [])
            ->map(fn($menu) => $menu['role'] . ': ' . $menu['key'])
            ->all();

        return [
            'template'     => ($snapshot['template']['name'] ?? '-') . ' v' . ($snapshot['template']['version'] ?? '?'),
            'theme'        => ($snapshot['theme']['name'] ?? '-') . ' v' . ($snapshot['theme']['version'] ?? '?'),
            'navigation'   => $navigation,
            'pages'        => $pages,
            'components'   => collect($snapshot['components'] ?? [])->pluck('key')->all(),
            'assets'       => count($snapshot['assets'] ?? []),
            'data_sources' => count($snapshot['data_sources'] ?? []),
        ];
    }

    // --------------------------- bagian internal ---------------------------

    private function resolveTemplate(Application $application, string $platform, ?AppTemplate $template, array &$errors, array &$warnings): ?AppTemplateVersion
    {
        if ($template === null) {
            $errors[] = $this->issue('Template', 'Belum ada template aktif untuk platform ini. Pilih lewat tombol "Pakai" di halaman Template.');

            return null;
        }

        if ($template->status !== RecordStatus::Active) {
            $errors[] = $this->issue('Template', "Template \"{$template->name}\" tidak aktif. Aktifkan atau pilih template lain.");

            return null;
        }

        if ($template->platform->value !== $platform) {
            $errors[] = $this->issue('Template', "Template \"{$template->name}\" bukan untuk platform {$platform}.");

            return null;
        }

        if ($template->application_id !== null && $template->application_id !== $application->id) {
            $errors[] = $this->issue('Template', "Template \"{$template->name}\" milik aplikasi lain.");

            return null;
        }

        $version = $this->latestFrozen($template->versions());

        if ($version === null) {
            $errors[] = $this->issue('Template', "Template \"{$template->name}\" belum memiliki versi beku. Bekukan sebuah versi di halaman Edit Template.");

            return null;
        }

        if ($version->schema_version > LayoutSchema::SCHEMA_VERSION) {
            $errors[] = $this->issue('Template', "Versi skema template ({$version->schema_version}) lebih baru dari yang didukung.");

            return null;
        }

        $draft = $this->draftOf($template->versions());

        if ($draft !== null) {
            $warnings[] = $this->issue(
                'Template',
                "Template \"{$template->name}\" memiliki draft v{$draft->version_number} yang belum dibekukan. Draft tidak ikut dipublikasikan (dipakai v{$version->version_number})."
            );
        }

        return $version;
    }

    private function resolveTheme(Application $application, string $platform, ?AppTheme $theme, array &$errors, array &$warnings): ?AppThemeVersion
    {
        if ($theme === null) {
            $errors[] = $this->issue('Tema', 'Belum ada tema untuk platform ini. Buat tema lalu jadikan Default di halaman Tema.');

            return null;
        }

        if ($theme->status !== RecordStatus::Active) {
            $errors[] = $this->issue('Tema', "Tema \"{$theme->name}\" tidak aktif.");

            return null;
        }

        if ($theme->platform->value !== $platform || $theme->application_id !== $application->id) {
            $errors[] = $this->issue('Tema', "Tema \"{$theme->name}\" tidak sesuai dengan aplikasi atau platform ini.");

            return null;
        }

        $version = $this->latestFrozen($theme->versions());

        if ($version === null) {
            $errors[] = $this->issue('Tema', "Tema \"{$theme->name}\" belum memiliki versi beku. Klik Bekukan Versi di halaman Edit Tema.");

            return null;
        }

        if ($version->schema_version > ThemeTokenSchema::SCHEMA_VERSION) {
            $errors[] = $this->issue('Tema', "Versi skema tema ({$version->schema_version}) lebih baru dari yang didukung.");

            return null;
        }

        $draft = $this->draftOf($theme->versions());

        if ($draft !== null) {
            $warnings[] = $this->issue(
                'Tema',
                "Tema \"{$theme->name}\" memiliki draft v{$draft->version_number} yang belum dibekukan. Draft tidak ikut dipublikasikan (dipakai v{$version->version_number})."
            );
        }

        return $version;
    }

    private function latestFrozen(HasMany $relation): ?Model
    {
        return $relation
            ->where('status', VersionStatus::Published->value)
            ->orderByDesc('version_number')
            ->first();
    }

    private function draftOf(HasMany $relation): ?Model
    {
        return $relation->where('status', VersionStatus::Draft->value)->first();
    }

    /**
     * Node yang sudah lolos validasi menjadi node snapshot: properti digabung dengan default,
     * nilai kosong dibuang. Sambil menelusuri, kumpulkan rujukan halaman, asset, dan data source.
     */
    private function normalizeNode(array $node, Collection $definitions, array &$found, string $pageKey): array
    {
        $definition = $definitions->get($node['type']);
        $props      = $this->registry->resolveProps($definition, is_array($node['props'] ?? null) ? $node['props'] : []);
        $schema     = $definition->properties_schema ?? [];

        foreach (SchemaValueCollector::collect($schema, $props, 'page_key') as $target) {
            $found['page_refs'][] = ['page' => $pageKey, 'node' => $node['id'], 'target' => (string) $target];
        }

        foreach (SchemaValueCollector::collect($schema, $props, 'asset_id') as $assetId) {
            $found['assets'][(int) $assetId] = true;
        }

        foreach (SchemaValueCollector::collect($schema, $props, 'data_source') as $sourceKey) {
            $found['data_sources'][(string) $sourceKey] = true;
        }

        $out = ['id' => $node['id'], 'type' => $node['type']];

        if ($props !== []) {
            $out['props'] = $props;
        }

        $style = $this->stripEmpty($node['style'] ?? []);

        if ($style !== []) {
            $out['style'] = $style;
        }

        $responsive = $this->stripEmpty($node['responsive'] ?? []);

        if ($responsive !== []) {
            $out['responsive'] = $responsive;
        }

        if (($node['visible'] ?? true) === false) {
            $out['visible'] = false;
        }

        $children = [];

        foreach ($node['children'] ?? [] as $child) {
            $children[] = $this->normalizeNode($child, $definitions, $found, $pageKey);
        }

        if ($children !== []) {
            $out['children'] = $children;
        }

        return $out;
    }

    /** Buang null dan array kosong secara rekursif. Nilai false dan 0 tetap dipertahankan. */
    private function stripEmpty(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $out = [];

        foreach ($value as $key => $item) {
            $item = $this->stripEmpty($item);

            if ($item === null || $item === []) {
                continue;
            }

            $out[$key] = $item;
        }

        return $out;
    }

    /**
     * Bentuk kanonik: kunci objek diurutkan, dan angka desimal bernilai bulat dijadikan integer
     * (MySQL mengembalikan 0.0 sebagai 0), supaya hash sama sebelum dan sesudah disimpan.
     */
    private function canonical(mixed $value): mixed
    {
        if (is_float($value) && floor($value) === $value && abs($value) < 1e15) {
            return (int) $value;
        }

        if (! is_array($value)) {
            return $value;
        }

        $isList = array_is_list($value);
        $out    = [];

        foreach ($value as $key => $item) {
            $out[$key] = $this->canonical($item);
        }

        if (! $isList) {
            ksort($out, SORT_STRING);
        }

        return $out;
    }

    private function issue(string $section, string $message): array
    {
        return ['section' => $section, 'message' => $message];
    }

    private function failed(array $errors, array $warnings): array
    {
        return [
            'errors'   => $errors,
            'warnings' => $warnings,
            'snapshot' => null,
            'hash'     => null,
            'refs'     => null,
            'summary'  => null,
        ];
    }
}