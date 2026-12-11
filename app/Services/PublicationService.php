<?php

namespace App\Services;

use App\Enums\PublicationAction;
use App\Models\AppConfigPublication;
use App\Models\AppPlatformConfig;
use App\Models\Application;
use DomainException;
use Illuminate\Support\Facades\DB;

class PublicationService
{
    public function __construct(
        private readonly PublicationBuilder $builder,
        private readonly PublicConfigService $publicConfig
    ) {}

    /** Bangun dan validasi tanpa menyimpan apa pun. */
    public function preview(Application $application, string $platform): array
    {
        $build  = $this->builder->build($application, $platform);
        $config = $application->platformConfigs()->where('platform', $platform)->with('activePublication')->first();
        $active = $config?->activePublication;

        return $build + [
            'active'       => $active,
            'identical'    => $active !== null && $build['hash'] !== null && hash_equals($active->snapshot_hash, $build['hash']),
            'next_version' => $this->nextVersion($application, $platform),
        ];
    }

    public function publish(Application $application, string $platform, ?string $note, ?int $userId): AppConfigPublication
    {
        $publication = DB::transaction(function () use ($application, $platform, $note, $userId) {
            // Kunci baris konfigurasi: dua admin yang menekan Publikasikan bersamaan akan diantre.
            $config = $this->lockedConfig($application, $platform);
            $build  = $this->builder->build($application, $platform);

            if ($build['errors'] !== []) {
                throw new DomainException(
                    'Konfigurasi belum valid (' . count($build['errors']) . ' masalah). Perbaiki terlebih dahulu; rinciannya ada di halaman ini.'
                );
            }

            $active = $config->activePublication;

            if ($active !== null && hash_equals($active->snapshot_hash, $build['hash'])) {
                throw new DomainException("Tidak ada perubahan: konfigurasi identik dengan publikasi aktif v{$active->version_number}.");
            }

            $publication = AppConfigPublication::create([
                'application_id'        => $application->id,
                'platform'              => $platform,
                'version_number'        => $this->nextVersion($application, $platform),
                'action'                => PublicationAction::Publish,
                'source_publication_id' => null,
                'template_version_id'   => $build['refs']['template_version_id'],
                'theme_version_id'      => $build['refs']['theme_version_id'],
                'layout_version_ids'    => $build['refs']['layout_version_ids'],
                'schema_version'        => PublicationBuilder::SNAPSHOT_VERSION,
                'snapshot'              => $build['snapshot'],
                'snapshot_hash'         => $build['hash'],
                'published_by'          => $userId,
                'published_at'          => now(),
                'change_note'           => $note,
            ]);

            $config->update([
                'active_publication_id'   => $publication->id,
                'has_unpublished_changes' => false,
            ]);

            return $publication;
        });

        // Setelah commit: buang cache pointer agar Flutter langsung menerima versi baru.
        $this->publicConfig->forget($application->key, $platform);

        return $publication;
    }

    /** Rollback = publikasi baru berisi salinan snapshot lama. Riwayat tidak diubah. */
    public function rollback(Application $application, string $platform, AppConfigPublication $source, ?string $note, ?int $userId): AppConfigPublication
    {
        $publication = DB::transaction(function () use ($application, $platform, $source, $note, $userId) {
            $config = $this->lockedConfig($application, $platform);

            if ($source->application_id !== $application->id || $source->platform->value !== $platform) {
                throw new DomainException('Publikasi tidak ditemukan pada aplikasi dan platform ini.');
            }

            $active = $config->activePublication;

            if ($active !== null && $active->id === $source->id) {
                throw new DomainException("Publikasi v{$source->version_number} sudah menjadi publikasi aktif.");
            }

            if ($active !== null && hash_equals($active->snapshot_hash, $source->snapshot_hash)) {
                throw new DomainException("Isi v{$source->version_number} identik dengan publikasi aktif v{$active->version_number}. Tidak ada yang perlu dipulihkan.");
            }

            $publication = AppConfigPublication::create([
                'application_id'        => $application->id,
                'platform'              => $platform,
                'version_number'        => $this->nextVersion($application, $platform),
                'action'                => PublicationAction::Rollback,
                'source_publication_id' => $source->id,
                'template_version_id'   => $source->template_version_id,
                'theme_version_id'      => $source->theme_version_id,
                'layout_version_ids'    => $source->layout_version_ids ?? [],
                'schema_version'        => $source->schema_version,
                'snapshot'              => $source->snapshot,
                'snapshot_hash'         => $source->snapshot_hash,
                'published_by'          => $userId,
                'published_at'          => now(),
                'change_note'           => ($note !== null && $note !== '') ? $note : "Rollback ke v{$source->version_number}",
            ]);

            $config->update(['active_publication_id' => $publication->id]);
            $this->refreshPending($config, $application, $platform);

            return $publication;
        });

        $this->publicConfig->forget($application->key, $platform);

        return $publication;
    }

    private function lockedConfig(Application $application, string $platform): AppPlatformConfig
    {
        AppPlatformConfig::firstOrCreate(['application_id' => $application->id, 'platform' => $platform]);

        return AppPlatformConfig::query()
            ->where('application_id', $application->id)
            ->where('platform', $platform)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function nextVersion(Application $application, string $platform): int
    {
        return ((int) AppConfigPublication::query()
            ->where('application_id', $application->id)
            ->where('platform', $platform)
            ->max('version_number')) + 1;
    }

    /** Setelah rollback: apakah data kerja saat ini berbeda dari publikasi yang baru aktif? */
    private function refreshPending(AppPlatformConfig $config, Application $application, string $platform): void
    {
        $config->load('activePublication');

        $build   = $this->builder->build($application, $platform);
        $active  = $config->activePublication;
        $pending = $build['hash'] === null || $active === null || ! hash_equals($active->snapshot_hash, $build['hash']);

        $config->update(['has_unpublished_changes' => $pending]);
    }
}
