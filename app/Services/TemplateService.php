<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\VersionStatus;
use App\Models\AppPlatformConfig;
use App\Models\AppTemplate;
use App\Models\AppTemplateVersion;
use App\Models\Application;
use App\Support\LayoutSchema;
use DomainException;
use Illuminate\Support\Facades\DB;
use LogicException;

class TemplateService
{
    public function __construct(private readonly TemplateContentValidator $validator) {}

    /** Isi awal template kosong: satu halaman home berisi satu teks. */
    public function blankContent(string $platform): array
    {
        return [
            'layout_config' => [
                'pages' => [
                    'home' => [
                        'root' => [
                            'id'       => 'home_root',
                            'type'     => 'column',
                            'props'    => ['gap' => 12],
                            'style'    => ['padding' => ['top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16]],
                            'children' => [
                                ['id' => 'home_title', 'type' => 'text', 'props' => ['content' => 'Halaman Beranda', 'style' => 'heading']],
                            ],
                        ],
                    ],
                ],
            ],
            'theme_config'      => ['default_mode' => 'system'],
            'navigation_config' => ['primary' => $platform === 'mobile' ? 'bottom_nav' : 'sidebar', 'secondary' => null],
        ];
    }

    public function create(Application $application, array $data, ?int $userId): AppTemplate
    {
        return DB::transaction(function () use ($application, $data, $userId) {
            $template = $application->templates()->create([
                'platform'    => $data['platform'],
                'key'         => $data['key'],
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'is_system'   => false,
                'status'      => RecordStatus::Active,
            ]);

            $content = $this->blankContent($data['platform']);

            $check = $this->validator->validate(
                $content['layout_config'],
                $content['theme_config'],
                $content['navigation_config'],
                $data['platform']
            );

            if (! $check['valid']) {
                throw new LogicException('Isi awal template tidak valid: ' . json_encode($check['errors']));
            }

            $version = $this->createVersion($template, $content + [
                'supported_components' => $check['supported_components'],
                'change_note'          => 'Versi awal',
            ], VersionStatus::Draft, $userId);

            $template->update(['current_version_id' => $version->id]);

            return $template;
        });
    }

    /** Salin template (sistem atau milik aplikasi ini) menjadi template milik aplikasi, versi 1 berstatus draft. */
    public function duplicate(Application $application, AppTemplate $source, string $key, string $name, ?int $userId): AppTemplate
    {
        return DB::transaction(function () use ($application, $source, $key, $name, $userId) {
            $latest = $source->versions()->orderByDesc('version_number')->first();

            if (! $latest) {
                throw new DomainException('Template sumber belum memiliki versi.');
            }

            $template = $application->templates()->create([
                'platform'         => $source->platform->value,
                'key'              => $key,
                'name'             => $name,
                'description'      => $source->description,
                // Preview asset hanya ikut disalin jika masih milik aplikasi yang sama.
                'preview_asset_id' => $source->application_id === $application->id ? $source->preview_asset_id : null,
                'is_system'        => false,
                'status'           => RecordStatus::Active,
            ]);

            $version = $this->createVersion($template, [
                'supported_components' => $latest->supported_components,
                'layout_config'        => $latest->layout_config,
                'theme_config'         => $latest->theme_config,
                'navigation_config'    => $latest->navigation_config,
                'change_note'          => "Disalin dari {$source->name} v{$latest->version_number}",
            ], VersionStatus::Draft, $userId);

            $template->update(['current_version_id' => $version->id]);

            return $template;
        });
    }

    /** Kunci pengaman edit bersamaan: berubah jika versi terakhir berganti atau isinya berubah. */
    public function lockFor(AppTemplateVersion $version): string
    {
        return sha1($version->id . '|' . json_encode([
            $version->layout_config,
            $version->theme_config,
            $version->navigation_config,
        ]));
    }

    /**
     * @param array{name:string, description:?string, preview_asset_id:?int} $meta
     * @param array{layout_config:array, theme_config:array, navigation_config:array, supported_components:array} $content
     */
    public function saveDraft(AppTemplate $template, array $meta, array $content, string $lock, ?string $note, ?int $userId): AppTemplateVersion
    {
        return DB::transaction(function () use ($template, $meta, $content, $lock, $note, $userId) {
            $working = $template->versions()->orderByDesc('version_number')->lockForUpdate()->first();

            if (! $working || ! hash_equals($this->lockFor($working), $lock)) {
                throw new DomainException(
                    'Template ini sudah diubah oleh orang lain atau halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                );
            }

            $attributes = [
                'supported_components' => $content['supported_components'],
                'layout_config'        => $content['layout_config'],
                'theme_config'         => $content['theme_config'],
                'navigation_config'    => $content['navigation_config'],
                'change_note'          => $note,
            ];

            if ($working->status === VersionStatus::Draft) {
                $working->update($attributes);
                $version = $working;
            } else {
                $attributes['change_note'] = $note ?: 'Perubahan template';
                $version = $this->createVersion($template, $attributes, VersionStatus::Draft, $userId);
            }

            $template->update([
                'name'               => $meta['name'],
                'description'        => $meta['description'],
                'preview_asset_id'   => $meta['preview_asset_id'],
                'current_version_id' => $version->id,
            ]);

            $this->markChangedIfInUse($template);

            return $version;
        });
    }

    /** Draft divalidasi ulang (data source atau asset bisa berubah sejak disimpan) sebelum dibekukan. */
    public function freeze(Application $application, AppTemplate $template): AppTemplateVersion
    {
        return DB::transaction(function () use ($application, $template) {
            $draft = $template->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                throw new DomainException('Tidak ada draft yang dapat dibekukan.');
            }

            $check = $this->validator->validate(
                $draft->layout_config,
                $draft->theme_config,
                $draft->navigation_config,
                $template->platform->value,
                $this->validator->contextFor($application)
            );

            if (! $check['valid']) {
                $first = collect($check['errors'])->flatten()->take(3)->implode(' | ');

                throw new DomainException("Draft belum valid dan tidak dapat dibekukan. Buka Edit lalu simpan ulang untuk melihat semua galat. Contoh: {$first}");
            }

            $draft->update([
                'status'               => VersionStatus::Published,
                'draft_slot'           => null,
                'published_at'         => now(),
                'supported_components' => $check['supported_components'],
            ]);

            $this->markChangedIfInUse($template);

            return $draft;
        });
    }

    /** Rollback: salin isi versi lama menjadi draft baru. Versi lama tidak diubah. */
    public function restore(AppTemplate $template, AppTemplateVersion $version, ?int $userId): AppTemplateVersion
    {
        return DB::transaction(function () use ($template, $version, $userId) {
            $hasDraft = $template->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->exists();

            if ($hasDraft) {
                throw new DomainException('Masih ada draft. Bekukan atau buang draft terlebih dahulu sebelum memulihkan versi lama.');
            }

            $draft = $this->createVersion($template, [
                'supported_components' => $version->supported_components,
                'layout_config'        => $version->layout_config,
                'theme_config'         => $version->theme_config,
                'navigation_config'    => $version->navigation_config,
                'change_note'          => "Dipulihkan dari v{$version->version_number}",
            ], VersionStatus::Draft, $userId);

            $template->update(['current_version_id' => $draft->id]);

            $this->markChangedIfInUse($template);

            return $draft;
        });
    }

    public function discardDraft(AppTemplate $template): void
    {
        DB::transaction(function () use ($template) {
            $draft = $template->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                throw new DomainException('Tidak ada draft yang dapat dibuang.');
            }

            if ($template->versions()->count() < 2) {
                throw new DomainException('Draft pertama tidak dapat dibuang karena belum ada versi lain.');
            }

            $draft->delete();

            $latest = $template->versions()->orderByDesc('version_number')->first();
            $template->update(['current_version_id' => $latest->id]);

            $this->markChangedIfInUse($template);
        });
    }

    public function toggleStatus(AppTemplate $template): RecordStatus
    {
        if ($template->status === RecordStatus::Active) {
            if ($this->isInUse($template)) {
                throw new DomainException('Template sedang dipakai oleh sebuah platform. Pilih template lain untuk platform itu terlebih dahulu.');
            }

            $template->update(['status' => RecordStatus::Inactive]);

            return RecordStatus::Inactive;
        }

        $template->update(['status' => RecordStatus::Active]);

        return RecordStatus::Active;
    }

    public function delete(AppTemplate $template): void
    {
        if ($template->is_system || $template->application_id === null) {
            throw new DomainException('Template sistem tidak dapat dihapus.');
        }

        if ($this->isInUse($template)) {
            throw new DomainException('Template sedang dipakai oleh sebuah platform. Pilih template lain untuk platform itu terlebih dahulu.');
        }

        $template->delete();
    }

    /** Pilih template ini untuk platformnya (Mobile dan Web independen). */
    public function activate(Application $application, AppTemplate $template): void
    {
        if ($template->status !== RecordStatus::Active) {
            throw new DomainException('Template tidak aktif. Aktifkan terlebih dahulu.');
        }

        if (! $template->versions()->where('status', VersionStatus::Published->value)->exists()) {
            throw new DomainException('Template belum memiliki versi beku. Bekukan sebuah versi terlebih dahulu.');
        }

        AppPlatformConfig::updateOrCreate(
            ['application_id' => $application->id, 'platform' => $template->platform->value],
            ['template_id' => $template->id, 'has_unpublished_changes' => true]
        );
    }

    private function createVersion(AppTemplate $template, array $attributes, VersionStatus $status, ?int $userId): AppTemplateVersion
    {
        $next = ((int) $template->versions()->max('version_number')) + 1;

        return $template->versions()->create($attributes + [
            'version_number' => $next,
            'schema_version' => LayoutSchema::SCHEMA_VERSION,
            'status'         => $status,
            'draft_slot'     => $status === VersionStatus::Draft ? 1 : null,
            'created_by'     => $userId,
        ]);
    }

    private function isInUse(AppTemplate $template): bool
    {
        return AppPlatformConfig::where('template_id', $template->id)->exists();
    }

    private function markChangedIfInUse(AppTemplate $template): void
    {
        AppPlatformConfig::where('template_id', $template->id)->update(['has_unpublished_changes' => true]);
    }
}
