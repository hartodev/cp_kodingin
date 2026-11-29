<?php

namespace App\Services;

use App\Enums\VersionStatus;
use App\Models\AppPlatformConfig;
use App\Models\AppTheme;
use App\Models\AppThemeVersion;
use App\Models\Application;
use App\Support\ThemeTokenSchema;
use DomainException;
use Illuminate\Support\Facades\DB;

class ThemeService
{
    public function create(Application $application, array $data, ?int $userId): AppTheme
    {
        return DB::transaction(function () use ($application, $data, $userId) {
            $isFirst = ! $application->themes()->where('platform', $data['platform'])->exists();

            $theme = $application->themes()->create([
                'platform'   => $data['platform'],
                'key'        => $data['key'],
                'name'       => $data['name'],
                'is_default' => $isFirst,
            ]);

            $version = $theme->versions()->create([
                'version_number' => 1,
                'schema_version' => ThemeTokenSchema::SCHEMA_VERSION,
                'tokens'         => ThemeTokenSchema::defaults(),
                'status'         => VersionStatus::Draft,
                'draft_slot'     => 1,
                'change_note'    => 'Versi awal',
                'created_by'     => $userId,
            ]);

            $theme->update(['current_version_id' => $version->id]);

            if ($isFirst) {
                $this->syncPlatformConfig($theme);
            }

            return $theme;
        });
    }

    /** Kunci pengaman edit bersamaan: berubah jika versi terakhir berganti atau isinya berubah. */
    public function lockFor(AppThemeVersion $version): string
    {
        return sha1($version->id . '|' . json_encode($version->tokens));
    }

    public function saveTokens(
        AppTheme $theme,
        string $name,
        array $tokens,
        string $lock,
        ?string $note,
        ?int $userId
    ): AppThemeVersion {
        return DB::transaction(function () use ($theme, $name, $tokens, $lock, $note, $userId) {
            $working = $theme->versions()->orderByDesc('version_number')->lockForUpdate()->first();

            if (! $working || ! hash_equals($this->lockFor($working), $lock)) {
                throw new DomainException(
                    'Tema ini sudah diubah oleh orang lain atau halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                );
            }

            $normalized = ThemeTokenSchema::normalize($tokens);

            if ($working->status === VersionStatus::Draft) {
                $working->update(['tokens' => $normalized, 'change_note' => $note]);
                $version = $working;
            } else {
                $version = $this->newDraft($theme, $normalized, $note ?: 'Perubahan tema', $userId);
            }

            $theme->update(['name' => $name, 'current_version_id' => $version->id]);
            $this->markChanged($theme);

            return $version;
        });
    }

    public function freeze(AppTheme $theme): AppThemeVersion
    {
        return DB::transaction(function () use ($theme) {
            $draft = $theme->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                throw new DomainException('Tidak ada draft yang dapat dibekukan.');
            }

            $draft->update([
                'status'       => VersionStatus::Published,
                'draft_slot'   => null,
                'published_at' => now(),
            ]);

            return $draft;
        });
    }

    public function restore(AppTheme $theme, AppThemeVersion $version, ?int $userId): AppThemeVersion
    {
        return DB::transaction(function () use ($theme, $version, $userId) {
            $hasDraft = $theme->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->exists();

            if ($hasDraft) {
                throw new DomainException('Masih ada draft. Bekukan atau buang draft terlebih dahulu sebelum memulihkan versi lama.');
            }

            $draft = $this->newDraft(
                $theme,
                ThemeTokenSchema::withDefaults($version->tokens ?? []),
                "Dipulihkan dari v{$version->version_number}",
                $userId
            );

            $theme->update(['current_version_id' => $draft->id]);
            $this->markChanged($theme);

            return $draft;
        });
    }

    public function discardDraft(AppTheme $theme): void
    {
        DB::transaction(function () use ($theme) {
            $draft = $theme->versions()
                ->where('status', VersionStatus::Draft->value)
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                throw new DomainException('Tidak ada draft yang dapat dibuang.');
            }

            if ($theme->versions()->count() < 2) {
                throw new DomainException('Draft pertama tidak dapat dibuang karena belum ada versi lain.');
            }

            $draft->delete(); // FK current_version_id otomatis menjadi NULL (nullOnDelete)

            $latest = $theme->versions()->orderByDesc('version_number')->first();
            $theme->update(['current_version_id' => $latest->id]);
            $this->markChanged($theme);
        });
    }

    public function setDefault(AppTheme $theme): void
    {
        DB::transaction(function () use ($theme) {
            AppTheme::where('application_id', $theme->application_id)
                ->where('platform', $theme->platform->value)
                ->update(['is_default' => false]);

            $theme->update(['is_default' => true]);
            $this->syncPlatformConfig($theme);
        });
    }

    public function delete(AppTheme $theme): void
    {
        if ($theme->is_default) {
            throw new DomainException('Tema default tidak dapat dihapus. Jadikan tema lain sebagai default terlebih dahulu.');
        }

        $theme->delete();
    }

    private function newDraft(AppTheme $theme, array $tokens, string $note, ?int $userId): AppThemeVersion
    {
        $next = ((int) $theme->versions()->max('version_number')) + 1;

        return $theme->versions()->create([
            'version_number' => $next,
            'schema_version' => ThemeTokenSchema::SCHEMA_VERSION,
            'tokens'         => $tokens,
            'status'         => VersionStatus::Draft,
            'draft_slot'     => 1,
            'change_note'    => $note,
            'created_by'     => $userId,
        ]);
    }

    private function syncPlatformConfig(AppTheme $theme): void
    {
        AppPlatformConfig::updateOrCreate(
            ['application_id' => $theme->application_id, 'platform' => $theme->platform->value],
            ['theme_id' => $theme->id, 'has_unpublished_changes' => true]
        );
    }

    /** Tandai belum dipublikasikan, hanya jika tema ini yang sedang dipakai platformnya. */
    private function markChanged(AppTheme $theme): void
    {
        AppPlatformConfig::where('application_id', $theme->application_id)
            ->where('platform', $theme->platform->value)
            ->where('theme_id', $theme->id)
            ->update(['has_unpublished_changes' => true]);
    }
}
