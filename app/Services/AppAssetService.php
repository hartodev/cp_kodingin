<?php

namespace App\Services;

use App\Models\AppAsset;
use App\Models\AppBranding;
use App\Models\AppConfigPublication;
use App\Models\Application;
use App\Models\AppTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AppAssetService
{
    private const DISK = 'public';

    /**
     * Simpan file. Jika file identik (checksum + jenis sama) sudah ada, pakai yang lama.
     *
     * @return array{0: AppAsset, 1: bool} [asset, apakahDuplikat]
     */
    public function upload(Application $application, string $type, UploadedFile $file, ?int $userId): array
    {
        $checksum = hash_file('sha256', $file->getRealPath());

        $existing = $application->assets()
            ->where('type', $type)
            ->where('checksum', $checksum)
            ->first();

        if ($existing) {
            return [$existing, true];
        }

        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $filename  = Str::uuid()->toString() . '.' . $extension;
        $directory = "app-assets/{$application->id}/{$type}";

        $path = $file->storeAs($directory, $filename, self::DISK);

        if ($path === false) {
            throw new RuntimeException('File gagal disimpan ke storage.');
        }

        [$width, $height] = $this->dimensions($file);

        try {
            $asset = $application->assets()->create([
                'type'          => $type,
                'disk'          => self::DISK,
                'path'          => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'mime_type'     => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes'    => $file->getSize(),
                'width'         => $width,
                'height'        => $height,
                'checksum'      => $checksum,
                'uploaded_by'   => $userId,
            ]);
        } catch (Throwable $e) {
            // Jangan tinggalkan file yatim jika insert database gagal.
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }

        return [$asset, false];
    }

    /**
     * Alasan asset tidak boleh dihapus (kosong = boleh).
     *
     * @return string[]
     */
    public function usageReasons(AppAsset $asset): array
    {
        $reasons = [];

        if (AppBranding::where('asset_id', $asset->id)->exists()) {
            $reasons[] = 'masih dipasang di Branding';
        }

        if (Application::where('icon_asset_id', $asset->id)->exists()) {
            $reasons[] = 'masih dipakai sebagai ikon aplikasi';
        }

        if (AppTemplate::where('preview_asset_id', $asset->id)->exists()) {
            $reasons[] = 'masih dipakai sebagai preview template';
        }

        return $reasons;
    }

    /**
     * Soft delete baris. File fisik dihapus hanya jika tidak dirujuk snapshot publikasi mana pun,
     * agar rollback ke publikasi lama tidak kehilangan gambarnya.
     */
    public function delete(AppAsset $asset): void
    {
        $disk = $asset->disk;
        $path = $asset->path;
        $referenced = $this->referencedByPublication($asset);

        $asset->delete();

        if (! $referenced) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function referencedByPublication(AppAsset $asset): bool
    {
        // Nama file berupa UUID sehingga unik dan aman dari masalah escape "/" di JSON.
        $filename = basename($asset->path);

        return AppConfigPublication::query()
            ->where('application_id', $asset->application_id)
            ->whereRaw('CAST(snapshot AS CHAR) LIKE ?', ['%' . $filename . '%'])
            ->exists();
    }

    /** @return array{0: int|null, 1: int|null} */
    private function dimensions(UploadedFile $file): array
    {
        $info = @getimagesize($file->getRealPath());

        return $info ? [$info[0], $info[1]] : [null, null];
    }
}
