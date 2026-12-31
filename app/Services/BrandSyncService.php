<?php

namespace App\Services;

use App\Enums\VersionStatus;
use App\Models\ActivityLog;
use App\Models\AppAsset;
use App\Models\AppPlatformConfig;
use App\Models\AppTheme;
use App\Models\Application;
use App\Support\AppAssetTypes;
use App\Support\Rinova;
use App\Support\ThemeTokenSchema;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sinkron brand dari Pengaturan (nama, logo, favicon, warna) ke satu aplikasi
 * Dynamic Platform (W2.2). Hasilnya baru sampai ke Flutter setelah dipublikasikan.
 *
 * Yang disentuh:
 *   identitas : name, mobile_name, web_name, short_name, tagline
 *   aset      : logo -> slot logo, login_logo, splash_logo, loading_logo
 *               favicon -> slot favicon (web) dan ikon aplikasi
 *   tema      : warna primary, secondary, button (+ app_bar kalau warnanya cukup gelap)
 *               di tema aktif tiap platform, sebagai DRAFT baru (opsional langsung dibekukan)
 *
 * Tema lama dan riwayat publikasi tidak pernah ditimpa.
 */
class BrandSyncService
{
    public const PLATFORMS = ['mobile', 'web'];

    /** Slot yang diisi dari logo situs: slot => jenis asset. */
    private const LOGO_SLOTS = [
        'logo' => 'logo',
        'login_logo' => 'login_logo',
        'splash_logo' => 'splash_logo',
        'loading_logo' => 'loading_logo',
    ];

    public function __construct(
        private readonly AppAssetService $assets,
        private readonly AppBrandingService $branding,
        private readonly ThemeService $themes,
        private readonly PublicationService $publications,
        private readonly PublicConfigService $publicConfig
    ) {}

    /** Rencana perubahan tanpa menyimpan apa pun. */
    public function plan(Application $application): array
    {
        $brand = Rinova::brandData();
        $identity = $this->identityTarget($brand);
        $current = $application->only(array_keys($identity));

        $logo = $this->sourceFile($brand['logo_path']);
        $favicon = $this->sourceFile($brand['favicon_path']);

        $themes = [];
        foreach (self::PLATFORMS as $platform) {
            $theme = $this->activeTheme($application, $platform);
            $latest = $theme?->versions()->orderByDesc('version_number')->first();
            $tokens = $latest ? ThemeTokenSchema::withDefaults($latest->tokens ?? []) : null;
            $themes[$platform] = [
                'theme' => $theme,
                'latest' => $latest,
                'before' => $tokens ? $this->colorsOf($tokens) : null,
                'after' => $tokens ? $this->colorsOf($this->applyColors($tokens, $brand)) : null,
                'changed' => $tokens ? $this->applyColors($tokens, $brand) !== $tokens : false,
            ];
        }

        $warnings = [];
        if (! $brand['colors']['custom']) {
            $warnings[] = 'Warna brand belum diatur di Pengaturan > Identitas. Tema memakai warna emas bawaan RINOVA.';
        }
        if ($logo === null) {
            $warnings[] = $brand['logo_path']
                ? 'Logo di Pengaturan berformat ' . strtoupper(pathinfo($brand['logo_path'], PATHINFO_EXTENSION) ?: '?') . ' atau filenya tidak ditemukan. Aplikasi butuh PNG, JPG, atau WEBP.'
                : 'Logo belum diunggah di Pengaturan > Identitas. Slot logo aplikasi tidak diubah.';
        }
        if ($favicon === null && $brand['favicon_path']) {
            $warnings[] = 'File favicon tidak ditemukan atau formatnya tidak didukung.';
        }
        if ($this->luminance($brand['colors']['primary']) > 0.55) {
            $warnings[] = 'Warna utama cukup terang, jadi AppBar mode terang tidak diubah supaya teks putih tetap terbaca.';
        }

        return [
            'brand' => $brand,
            'identity' => ['current' => $current, 'target' => $identity, 'changed' => array_diff_assoc(array_map('strval', $identity), array_map('strval', $current)) !== []],
            'logo' => $logo,
            'favicon' => $favicon,
            'themes' => $themes,
            'warnings' => $warnings,
        ];
    }

    /**
     * Jalankan sinkron.
     *
     * @param array{identity?:bool, assets?:bool, theme?:bool, freeze?:bool, publish?:bool} $options
     * @return array{changes: array<int,string>, warnings: array<int,string>, published: array<string,int>}
     */
    public function sync(Application $application, array $options, ?int $userId): array
    {
        $o = $options + ['identity' => true, 'assets' => true, 'theme' => true, 'freeze' => true, 'publish' => false];
        $plan = $this->plan($application);
        $brand = $plan['brand'];
        $changes = [];
        $warnings = $plan['warnings'];

        DB::transaction(function () use ($application, $o, $plan, $brand, $userId, &$changes, &$warnings) {
            if ($o['identity'] && $plan['identity']['changed']) {
                $application->update($plan['identity']['target']);
                $changes[] = 'Nama aplikasi menjadi "' . $plan['identity']['target']['name'] . '".';
                $this->markChanged($application, null);
            }

            if ($o['assets']) {
                if ($plan['logo'] !== null) {
                    foreach (self::LOGO_SLOTS as $slot => $type) {
                        $asset = $this->importAsset($application, $type, $plan['logo'], $userId);
                        if ($asset === null) {
                            continue;
                        }
                        foreach (AppAssetTypes::SLOTS[$slot]['platforms'] as $platform) {
                            if ($this->assignIfDifferent($application, $slot, $platform, $asset)) {
                                $changes[] = 'Logo dipasang di slot ' . AppAssetTypes::SLOTS[$slot]['label'] . " ({$platform}).";
                            }
                        }
                    }
                }

                if ($plan['favicon'] !== null) {
                    $fav = $this->importAsset($application, 'favicon', $plan['favicon'], $userId);
                    if ($fav && $this->assignIfDifferent($application, 'favicon', 'web', $fav)) {
                        $changes[] = 'Favicon dipasang (web).';
                    }
                }

                // Ikon aplikasi: favicon (persegi) kalau ada, kalau tidak pakai logo.
                $iconSource = $plan['favicon'] ?? $plan['logo'];
                if ($iconSource !== null) {
                    $icon = $this->importAsset($application, 'icon', $iconSource, $userId);
                    if ($icon && (int) $application->icon_asset_id !== (int) $icon->id) {
                        $this->branding->assign($application, 'app_icon', null, $icon->id);
                        $application->refresh();
                        $changes[] = 'Ikon aplikasi diperbarui.';
                    }
                }
            }

            if ($o['theme']) {
                foreach ($plan['themes'] as $platform => $info) {
                    if ($info['theme'] === null) {
                        $warnings[] = "Platform {$platform} belum punya tema aktif, warna tidak disinkronkan.";
                        continue;
                    }
                    if (! $info['changed']) {
                        continue;
                    }
                    $version = $this->writeThemeDraft($info['theme'], $brand, $userId);
                    $changes[] = "Warna tema \"{$info['theme']->name}\" ({$platform}) disimpan sebagai draft v{$version->version_number}.";

                    if ($o['freeze']) {
                        $frozen = $this->themes->freeze($info['theme']);
                        $changes[] = "Draft v{$frozen->version_number} langsung dibekukan.";
                    }
                }
            }
        });

        $published = [];
        if ($o['publish']) {
            foreach (self::PLATFORMS as $platform) {
                if (! $application->platformConfigs()->where('platform', $platform)->whereNotNull('active_publication_id')->exists()
                    && $platform !== 'mobile') {
                    continue; // web hanya dipublikasikan kalau sebelumnya sudah pernah
                }
                try {
                    $pub = $this->publications->publish($application->fresh(), $platform, 'Sinkron brand dari Pengaturan', $userId);
                    $published[$platform] = $pub->version_number;
                    $changes[] = "Konfigurasi {$platform} dipublikasikan sebagai v{$pub->version_number}.";
                } catch (DomainException $e) {
                    $warnings[] = "Publikasi {$platform}: " . $e->getMessage();
                }
            }
        }

        $this->publicConfig->forget($application->key);

        ActivityLog::record('dp.brand_sync', "Sinkron brand ke aplikasi {$application->key}", $application, [
            'opsi' => $o,
            'perubahan' => $changes,
            'peringatan' => $warnings,
        ], null, 200);

        return ['changes' => $changes, 'warnings' => array_values(array_unique($warnings)), 'published' => $published];
    }

    // ------------------------------------------------------------------

    private function identityTarget(array $brand): array
    {
        return [
            'name' => Str::limit($brand['name'], 120, ''),
            'mobile_name' => Str::limit($brand['name'], 120, ''),
            'web_name' => Str::limit($brand['name'], 120, ''),
            'short_name' => Str::limit($brand['short_name'], 40, ''),
            'tagline' => $brand['tagline'] !== null ? Str::limit($brand['tagline'], 160, '') : null,
        ];
    }

    /** Path file di disk public yang boleh dipakai aplikasi, atau null. */
    private function sourceFile(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'ico'], true)) {
            return null;
        }

        try {
            return Storage::disk('public')->exists($path) ? $path : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function importAsset(Application $application, string $type, string $path, ?int $userId): ?AppAsset
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, AppAssetTypes::TYPES[$type]['mimes'], true)) {
            return null;
        }

        $disk = Storage::disk('public');
        $file = new UploadedFile($disk->path($path), basename($path), $disk->mimeType($path) ?: null, null, true);
        [$asset] = $this->assets->upload($application, $type, $file, $userId);

        return $asset;
    }

    private function assignIfDifferent(Application $application, string $slot, string $platform, AppAsset $asset): bool
    {
        $current = $application->brandings()->where('slot', $slot)->where('platform', $platform)->where('sort_order', 0)->value('asset_id');
        if ((int) $current === (int) $asset->id) {
            return false;
        }
        $this->branding->assign($application, $slot, $platform, $asset->id);

        return true;
    }

    private function activeTheme(Application $application, string $platform): ?AppTheme
    {
        $config = $application->platformConfigs()->where('platform', $platform)->first();
        $theme = $config?->theme_id ? AppTheme::query()->find($config->theme_id) : null;

        return $theme ?? $application->themes()->where('platform', $platform)->where('is_default', true)->first();
    }

    /** Ganti warna brand di token; sisanya tetap. */
    private function applyColors(array $tokens, array $brand): array
    {
        $primary = $brand['colors']['primary'];
        $secondary = $brand['colors']['secondary'];
        $darkBar = $this->luminance($primary) <= 0.55;

        foreach (['light', 'dark'] as $mode) {
            $tokens[$mode]['colors']['primary'] = $primary;
            $tokens[$mode]['colors']['secondary'] = $secondary;
            $tokens[$mode]['colors']['button'] = $primary;
        }
        if ($darkBar) {
            $tokens['light']['colors']['app_bar'] = $primary;
        }

        return $tokens;
    }

    private function colorsOf(array $tokens): array
    {
        $out = [];
        foreach (['light', 'dark'] as $mode) {
            foreach (['primary', 'secondary', 'button', 'app_bar'] as $key) {
                $out[$mode][$key] = $tokens[$mode]['colors'][$key] ?? null;
            }
        }

        return $out;
    }

    private function writeThemeDraft(AppTheme $theme, array $brand, ?int $userId)
    {
        $latest = $theme->versions()->orderByDesc('version_number')->lockForUpdate()->first();
        $tokens = ThemeTokenSchema::normalize($this->applyColors(ThemeTokenSchema::withDefaults($latest->tokens ?? []), $brand));
        $note = 'Sinkron warna brand dari Pengaturan';

        if ($latest->status === VersionStatus::Draft) {
            $latest->update(['tokens' => $tokens, 'change_note' => $note]);
            $version = $latest;
        } else {
            $version = $theme->versions()->create([
                'version_number' => (int) $latest->version_number + 1,
                'schema_version' => ThemeTokenSchema::SCHEMA_VERSION,
                'tokens' => $tokens,
                'status' => VersionStatus::Draft,
                'draft_slot' => 1,
                'change_note' => $note,
                'created_by' => $userId,
            ]);
        }

        $theme->update(['current_version_id' => $version->id]);
        AppPlatformConfig::where('application_id', $theme->application_id)
            ->where('platform', $theme->platform->value)
            ->where('theme_id', $theme->id)
            ->update(['has_unpublished_changes' => true]);

        return $version;
    }

    private function markChanged(Application $application, ?string $platform): void
    {
        $q = $application->platformConfigs();
        if ($platform !== null) {
            $q->where('platform', $platform);
        }
        $q->update(['has_unpublished_changes' => true]);
    }

    /** Luminans relatif 0..1 dari warna hex. */
    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $c = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [0, 2, 4]);
        $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}