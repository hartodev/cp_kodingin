<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\VersionStatus;
use App\Models\AppLayout;
use App\Models\AppLayoutVersion;
use App\Models\AppPlatformConfig;
use App\Models\AppTemplate;
use App\Models\Application;
use App\Support\LayoutSchema;
use DomainException;
use Illuminate\Support\Facades\DB;

class LayoutService
{
    public function __construct(
        private readonly LayoutValidator $validator,
        private readonly TemplateContentValidator $context
    ) {}

    /** Isi awal layout kosong: satu column berisi satu teks. */
    public function blankStructure(): array
    {
        return ['root' => [
            'id'       => 'page_root',
            'type'     => 'column',
            'props'    => ['gap' => 12],
            'style'    => ['padding' => ['top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16]],
            'children' => [
                ['id' => 'page_title', 'type' => 'text', 'props' => ['content' => 'Halaman Baru', 'style' => 'heading']],
            ],
        ]];
    }

    /** Ambil satu halaman dari versi terakhir template (sistem atau milik aplikasi ini). Format sumber: "idTemplate:pageKey". */
    public function structureFromTemplate(Application $application, string $platform, string $source): array
    {
        [$id, $page] = explode(':', $source, 2) + [1 => ''];

        $template = AppTemplate::query()
            ->whereKey((int) $id)
            ->where('platform', $platform)
            ->where(fn($q) => $q->whereNull('application_id')->orWhere('application_id', $application->id))
            ->first();

        $version = $template?->versions()->orderByDesc('version_number')->first();
        $root    = $version?->layout_config['pages'][$page]['root'] ?? null;

        if (! is_array($root)) {
            throw new DomainException('Halaman template sumber tidak ditemukan.');
        }

        return ['root' => $root];
    }

    /** @return array{errors: array<string,string>, components: string[]} */
    public function validateStructure(Application $application, AppLayout $layout, array $structure): array
    {
        return $this->validator->validate(
            $structure,
            $layout->platform->value,
            $this->context->contextFor($application)
        );
    }

    public function create(Application $application, array $data, ?array $structure, ?int $userId, string $note = 'Versi awal'): AppLayout
    {
        return DB::transaction(function () use ($application, $data, $structure, $userId, $note) {
            $layout = $application->layouts()->create([
                'platform' => $data['platform'],
                'page_key' => $data['page_key'],
                'name'     => $data['name'],
                'status'   => RecordStatus::Active,
            ]);

            $version = $this->createVersion($layout, $structure ?? $this->blankStructure(), $note, $userId);

            $layout->update(['current_version_id' => $version->id]);
            $this->markChanged($layout);

            return $layout;
        });
    }

    public function duplicate(Application $application, AppLayout $source, string $pageKey, string $name, ?int $userId): AppLayout
    {
        $latest = $source->versions()->orderByDesc('version_number')->first();

        if (! $latest) {
            throw new DomainException('Layout sumber belum memiliki versi.');
        }

        return $this->create(
            $application,
            ['platform' => $source->platform->value, 'page_key' => $pageKey, 'name' => $name],
            is_array($latest->structure) ? $latest->structure : null,
            $userId,
            "Disalin dari {$source->name} v{$latest->version_number}"
        );
    }

    /**
     * Kunci pengaman edit bersamaan. Selalu hitung dari model yang baru dimuat dari database,
     * karena MySQL mengurutkan ulang kunci JSON.
     */
    public function lockFor(AppLayoutVersion $version): string
    {
        return sha1($version->id . '|' . json_encode($version->structure));
    }

    public function saveDraft(AppLayout $layout, array $structure, string $lock, ?string $note, ?int $userId): AppLayoutVersion
    {
        return DB::transaction(function () use ($layout, $structure, $lock, $note, $userId) {
            $working = $layout->versions()->orderByDesc('version_number')->lockForUpdate()->first();

            if (! $working || ! hash_equals($this->lockFor($working), $lock)) {
                throw new DomainException(
                    'Layout ini sudah diubah oleh orang lain atau halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                );
            }

            if ($working->status === VersionStatus::Draft) {
                $working->update([
                    'structure'   => $structure,
                    'change_note' => ($note !== null && $note !== '') ? $note : $working->change_note,
                ]);
                $version = $working;
            } else {
                $version = $this->createVersion($layout, $structure, $note ?: 'Perubahan layout', $userId);
            }

            $layout->update(['current_version_id' => $version->id]);
            $this->markChanged($layout);

            return $version->refresh();
        });
    }

    /** Draft divalidasi penuh (termasuk data source dan asset terkini) sebelum dibekukan. */
    public function freeze(Application $application, AppLayout $layout): AppLayoutVersion
    {
        return DB::transaction(function () use ($application, $layout) {
            $draft = $layout->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                throw new DomainException('Tidak ada draft yang dapat dibekukan.');
            }

            $result = $this->validateStructure($application, $layout, is_array($draft->structure) ? $draft->structure : []);

            if ($result['errors'] !== []) {
                $first = collect($result['errors'])->take(3)->map(fn($message, $path) => "{$path}: {$message}")->implode(' | ');

                throw new DomainException(
                    'Draft belum valid dan tidak dapat dibekukan (' . count($result['errors']) . " masalah). Buka Builder untuk melihat semuanya. Contoh: {$first}"
                );
            }

            $draft->update([
                'status'       => VersionStatus::Published,
                'draft_slot'   => null,
                'published_at' => now(),
            ]);

            $this->markChanged($layout);

            return $draft;
        });
    }

    /** Rollback: salin isi versi lama menjadi draft baru. Versi lama tidak diubah. */
    public function restore(AppLayout $layout, AppLayoutVersion $version, ?int $userId): AppLayoutVersion
    {
        return DB::transaction(function () use ($layout, $version, $userId) {
            $hasDraft = $layout->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->exists();

            if ($hasDraft) {
                throw new DomainException('Masih ada draft. Bekukan atau buang draft terlebih dahulu sebelum memulihkan versi lama.');
            }

            $draft = $this->createVersion(
                $layout,
                is_array($version->structure) ? $version->structure : $this->blankStructure(),
                "Dipulihkan dari v{$version->version_number}",
                $userId
            );

            $layout->update(['current_version_id' => $draft->id]);
            $this->markChanged($layout);

            return $draft;
        });
    }

    public function discardDraft(AppLayout $layout): void
    {
        DB::transaction(function () use ($layout) {
            $draft = $layout->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                throw new DomainException('Tidak ada draft yang dapat dibuang.');
            }

            if ($layout->versions()->count() < 2) {
                throw new DomainException('Draft pertama tidak dapat dibuang karena belum ada versi lain.');
            }

            $draft->delete();

            $latest = $layout->versions()->orderByDesc('version_number')->first();
            $layout->update(['current_version_id' => $latest->id]);

            $this->markChanged($layout);
        });
    }

    public function toggleStatus(AppLayout $layout): RecordStatus
    {
        $next = $layout->status === RecordStatus::Active ? RecordStatus::Inactive : RecordStatus::Active;

        $layout->update(['status' => $next]);
        $this->markChanged($layout);

        return $next;
    }

    public function delete(AppLayout $layout): void
    {
        $this->markChanged($layout);

        $layout->delete();
    }

    private function createVersion(AppLayout $layout, array $structure, string $note, ?int $userId): AppLayoutVersion
    {
        $next = ((int) $layout->versions()->max('version_number')) + 1;

        return $layout->versions()->create([
            'version_number' => $next,
            'schema_version' => LayoutSchema::SCHEMA_VERSION,
            'structure'      => $structure,
            'status'         => VersionStatus::Draft,
            'draft_slot'     => 1,
            'change_note'    => $note,
            'created_by'     => $userId,
        ]);
    }

    /** Layout memengaruhi satu platform: tandai belum dipublikasikan. */
    private function markChanged(AppLayout $layout): void
    {
        AppPlatformConfig::where('application_id', $layout->application_id)
            ->where('platform', $layout->platform->value)
            ->update(['has_unpublished_changes' => true]);
    }
}
