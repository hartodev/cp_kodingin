<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Ekspor dan impor seluruh data Dynamic Platform (aplikasi, tema, template,
 * layout, navigasi, data source, publikasi) dalam satu file JSON.
 *
 *   php artisan rinova:dp-export                      -> tulis file JSON dari database
 *   DynamicPlatformData::import()                     -> isi database kosong dari file JSON
 *
 * File: database/seeders/data/dynamic_platform.json (ikut di-commit ke git).
 * Catatan: file gambar asset (logo, banner) tidak ikut; hanya datanya.
 */
final class DynamicPlatformData
{
    public const PATH = 'database/seeders/data/dynamic_platform.json';

    /** Urutan aman untuk impor. */
    public const TABLES = [
        'app_component_definitions',
        'applications',
        'app_assets',
        'app_brandings',
        'app_themes',
        'app_theme_versions',
        'app_templates',
        'app_template_versions',
        'app_layouts',
        'app_layout_versions',
        'app_navigation_menus',
        'app_data_sources',
        'app_platform_configs',
        'app_config_publications',
    ];

    public static function path(?string $path = null): string
    {
        return base_path($path ?? self::PATH);
    }

    /** @return array<string,int> jumlah baris per tabel */
    public static function export(?string $path = null): array
    {
        $tables = [];
        $counts = [];

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} tidak ada. Jalankan migrate dulu.");
            }

            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
            $tables[$table] = $rows;
            $counts[$table] = count($rows);
        }

        $payload = [
            'format' => 1,
            'exported_at' => now()->toIso8601String(),
            'counts' => $counts,
            'tables' => $tables,
        ];

        $file = self::path($path);
        File::ensureDirectoryExists(dirname($file));
        File::put($file, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

        return $counts;
    }

    public static function load(?string $path = null): ?array
    {
        $file = self::path($path);

        if (! File::exists($file)) {
            return null;
        }

        $data = json_decode((string) File::get($file), true);

        return is_array($data) && isset($data['tables']) ? $data : null;
    }

    /**
     * Isi tabel Dynamic Platform dari file JSON.
     * Dilewati kalau tabel applications sudah berisi (kecuali $force).
     *
     * @return array<string,int|bool>
     */
    public static function import(?string $path = null, bool $force = false): array
    {
        if (! $force && DB::table('applications')->exists()) {
            return ['skipped' => true];
        }

        $data = self::load($path);
        if ($data === null) {
            return ['missing' => true];
        }

        $counts = [];
        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABLES as $table) {
                $rows = $data['tables'][$table] ?? [];
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insertOrIgnore($chunk);
                }
                $counts[$table] = count($rows);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return $counts;
    }
}