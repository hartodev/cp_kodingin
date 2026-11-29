<?php

namespace App\Services;

use App\Models\AppBranding;
use App\Models\Application;
use Illuminate\Support\Facades\DB;

class AppBrandingService
{
    public function assign(
        Application $application,
        string $slot,
        ?string $platform,
        int $assetId,
        int $sortOrder = 0
    ): void {
        $multiple = \App\Support\AppAssetTypes::SLOTS[$slot]['multiple'];

        DB::transaction(function () use ($application, $slot, $platform, $assetId, $sortOrder, $multiple) {
            if ($slot === 'app_icon') {
                $application->update(['icon_asset_id' => $assetId]);
                $this->markChanged($application, null);

                return;
            }

            AppBranding::updateOrCreate(
                [
                    'application_id' => $application->id,
                    'platform'       => $platform,
                    'slot'           => $slot,
                    'sort_order'     => $multiple ? $sortOrder : 0,
                ],
                ['asset_id' => $assetId]
            );

            $this->markChanged($application, $platform);
        });
    }

    public function remove(AppBranding $branding): void
    {
        $application = $branding->application;
        $platform    = $branding->platform->value;

        $branding->delete();

        $this->markChanged($application, $platform);
    }

    public function clearIcon(Application $application): void
    {
        $application->update(['icon_asset_id' => null]);

        $this->markChanged($application, null);
    }

    /** Tandai bahwa ada perubahan yang belum dipublikasikan (null = semua platform). */
    private function markChanged(Application $application, ?string $platform): void
    {
        $query = $application->platformConfigs();

        if ($platform !== null) {
            $query->where('platform', $platform);
        }

        $query->update(['has_unpublished_changes' => true]);
    }
}
