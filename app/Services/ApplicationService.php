<?php

namespace App\Services;

use App\Enums\Platform;
use App\Models\Application;
use Illuminate\Support\Facades\DB;

class ApplicationService
{
    public function __construct(private readonly PublicConfigService $publicConfig) {}

    /**
     * Buat aplikasi + 2 baris konfigurasi platform (mobile, web) dalam satu transaksi.
     */
    public function create(array $data): Application
    {
        return DB::transaction(function () use ($data) {
            $application = Application::create($data);

            foreach ([Platform::Mobile, Platform::Web] as $platform) {
                $application->platformConfigs()->create(['platform' => $platform]);
            }

            return $application;
        });
    }

    public function update(Application $application, array $data): Application
    {
        $application->update($data);

        // Status aktif/nonaktif memengaruhi Public API: buang cache pointer kedua platform.
        $this->publicConfig->forget($application->key);

        return $application;
    }

    /**
     * Soft delete. Data turunan tidak dihapus; aplikasi bisa dipulihkan.
     */
    public function delete(Application $application): void
    {
        $application->delete();

        $this->publicConfig->forget($application->key);
    }
}
