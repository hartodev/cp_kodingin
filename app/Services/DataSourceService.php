<?php

namespace App\Services;

use App\Models\AppDataSource;
use App\Models\Application;
use Illuminate\Support\Facades\DB;

class DataSourceService
{
    public function create(Application $application, array $attributes): AppDataSource
    {
        return DB::transaction(function () use ($application, $attributes) {
            $dataSource = $application->dataSources()->create($attributes);

            $this->markChanged($application);

            return $dataSource;
        });
    }

    public function update(AppDataSource $dataSource, array $attributes): AppDataSource
    {
        return DB::transaction(function () use ($dataSource, $attributes) {
            $dataSource->update($attributes);

            $this->markChanged($dataSource->application);

            return $dataSource;
        });
    }

    /**
     * Belum ada pemeriksaan "masih dipakai layout" karena Layout Builder belum dibuat.
     * Pemeriksaan itu ditambahkan di Phase 8.
     */
    public function delete(AppDataSource $dataSource): void
    {
        DB::transaction(function () use ($dataSource) {
            $application = $dataSource->application;

            $dataSource->delete();

            $this->markChanged($application);
        });
    }

    /** Data source memengaruhi kedua platform, sehingga keduanya ditandai belum dipublikasikan. */
    private function markChanged(Application $application): void
    {
        $application->platformConfigs()->update(['has_unpublished_changes' => true]);
    }
}
