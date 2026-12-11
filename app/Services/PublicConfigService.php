<?php

namespace App\Services;

use App\Models\AppConfigPublication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Membaca publikasi aktif untuk Public API, dengan cache dua lapis:
 *  - pointer : publikasi mana yang aktif (kecil, TTL pendek, dihapus saat Publish/Rollback)
 *  - bundle  : isi konfigurasi hasil transformasi, kunci = ID publikasi (tidak berubah), TTL panjang
 */
class PublicConfigService
{
    private const PLATFORMS   = ['mobile', 'web'];
    private const POINTER_TTL = 300;    // detik
    private const BUNDLE_TTL  = 86400;  // detik

    /**
     * @return array{pub_id:int, version:int, hash:string, schema_version:int, published_at:string}|null
     */
    public function pointer(string $appKey, string $platform): ?array
    {
        $key    = $this->pointerKey($appKey, $platform);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        // Kolom snapshot sengaja tidak ikut dimuat: pointer harus ringan.
        $row = DB::table('applications as a')
            ->join('app_platform_configs as c', 'c.application_id', '=', 'a.id')
            ->join('app_config_publications as p', 'p.id', '=', 'c.active_publication_id')
            ->where('a.key', $appKey)
            ->where('a.status', 'active')
            ->whereNull('a.deleted_at')
            ->where('c.platform', $platform)
            ->select(['p.id as pub_id', 'p.version_number', 'p.snapshot_hash', 'p.schema_version', 'p.published_at'])
            ->first();

        if ($row === null) {
            return null;
        }

        $pointer = [
            'pub_id'         => (int) $row->pub_id,
            'version'        => (int) $row->version_number,
            'hash'           => (string) $row->snapshot_hash,
            'schema_version' => (int) $row->schema_version,
            'published_at'   => \Illuminate\Support\Carbon::parse($row->published_at)->toIso8601String(),
        ];

        Cache::put($key, $pointer, self::POINTER_TTL);

        return $pointer;
    }

    /** Isi konfigurasi lengkap (sudah ditransformasi untuk klien), atau null jika publikasi tidak ditemukan. */
    public function bundle(array $pointer): ?array
    {
        $key    = 'dp:pub:' . $pointer['pub_id'] . ':' . $this->fingerprint();
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $publication = AppConfigPublication::query()->find($pointer['pub_id']);

        if ($publication === null) {
            return null;
        }

        $data = $this->transform($publication);

        Cache::put($key, $data, self::BUNDLE_TTL);

        return $data;
    }

    /**
     * ETag per cakupan (version, config, theme, ...). Memuat ID publikasi, jadi setelah rollback
     * ETag berubah walau hash isinya sama dengan versi lama.
     */
    public function etag(array $pointer, string $scope): string
    {
        return '"' . substr(hash('sha256', implode('|', [
            $scope,
            $pointer['pub_id'],
            $pointer['hash'],
            $this->fingerprint(),
        ])), 0, 32) . '"';
    }

    /** Hapus pointer. Dipanggil setelah Publish, Rollback, dan perubahan Aplikasi. */
    public function forget(string $appKey, ?string $platform = null): void
    {
        foreach ($platform !== null ? [$platform] : self::PLATFORMS as $item) {
            Cache::forget($this->pointerKey($appKey, $item));
        }
    }

    // ─────────────────────────── bagian internal ───────────────────────────

    private function pointerKey(string $appKey, string $platform): string
    {
        return "dp:ptr:{$appKey}:{$platform}";
    }

    /** Berubah jika domain atau URL storage berubah, supaya URL asset lama tidak tersaji dari cache. */
    private function fingerprint(): string
    {
        return substr(sha1(config('app.url') . '|' . config('filesystems.disks.public.url')), 0, 10);
    }

    private function transform(AppConfigPublication $publication): array
    {
        $snapshot = is_array($publication->snapshot) ? $publication->snapshot : [];

        $urls   = [];
        $assets = [];

        foreach ($snapshot['assets'] ?? [] as $asset) {
            $url                = $this->urlFor($asset);
            $urls[$asset['id']] = $url;

            $assets[] = [
                'id'        => $asset['id'],
                'type'      => $asset['type'],
                'url'       => $url,
                'mime_type' => $asset['mime_type'] ?? null,
                'width'     => $asset['width'] ?? null,
                'height'    => $asset['height'] ?? null,
            ];
        }

        $branding = array_map(
            fn(array $row) => $row + ['url' => $urls[$row['asset_id']] ?? null],
            $snapshot['branding'] ?? []
        );

        $iconId = $snapshot['app_icon_asset_id'] ?? null;

        return [
            'meta' => [
                'platform'       => $publication->platform->value,
                'version'        => $publication->version_number,
                'hash'           => $publication->snapshot_hash,
                'schema_version' => $snapshot['schema_version'] ?? $publication->schema_version,
                'action'         => $publication->action->value,
                'published_at'   => $publication->published_at->toIso8601String(),
            ],
            'application'  => $snapshot['application'] ?? [],
            'app_icon'     => $iconId !== null ? ['asset_id' => $iconId, 'url' => $urls[$iconId] ?? null] : null,
            'branding'     => $branding,
            'assets'       => $assets,
            'theme'        => $snapshot['theme'] ?? [],
            'template'     => $snapshot['template'] ?? [],
            'navigation'   => $snapshot['navigation'] ?? [],
            'pages'        => $snapshot['pages'] ?? [],
            'components'   => $snapshot['components'] ?? [],
            'data_sources' => $snapshot['data_sources'] ?? [],
        ];
    }

    private function urlFor(array $asset): ?string
    {
        try {
            return Storage::disk($asset['disk'] ?? 'public')->url($asset['path']);
        } catch (Throwable) {
            return null;
        }
    }
}
