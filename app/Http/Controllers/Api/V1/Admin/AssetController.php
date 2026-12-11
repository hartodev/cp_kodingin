<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\AssignBrandingRequest;
use App\Http\Requests\Admin\StoreAppAssetRequest;
use App\Http\Resources\Api\AssetResource;
use App\Models\AppAsset;
use App\Models\AppBranding;
use App\Models\Application;
use App\Services\AppAssetService;
use App\Services\AppBrandingService;
use App\Support\AppAssetTypes;
use Illuminate\Http\JsonResponse;

class AssetController extends ApiController
{
    public function __construct(
        private readonly AppAssetService $assets,
        private readonly AppBrandingService $branding
    ) {}

    public function index(Application $application): JsonResponse
    {
        return $this->ok($this->payload($application));
    }

    /** multipart/form-data: type (logo, login_logo, splash_logo, favicon, loading_logo, banner, icon) dan file. */
    public function store(StoreAppAssetRequest $request, Application $application): JsonResponse
    {
        [$asset, $duplicate] = $this->assets->upload(
            $application,
            $request->validated('type'),
            $request->file('file'),
            $this->userId($request)
        );

        $data = (new AssetResource($asset))->resolve();

        return $duplicate
            ? $this->ok($data, 'File yang sama sudah pernah diunggah, asset lama dipakai kembali.')
            : $this->created($data, 'Asset berhasil diunggah.');
    }

    public function destroy(Application $application, AppAsset $asset): JsonResponse
    {
        $reasons = $this->assets->usageReasons($asset);

        if ($reasons !== []) {
            return $this->fail('Asset tidak dapat dihapus karena ' . implode(' dan ', $reasons) . '. Lepas dulu pemasangannya.', 409);
        }

        $this->assets->delete($asset);

        return $this->ok(null, 'Asset berhasil dihapus.');
    }

    /** Isian: slot, platform (diabaikan untuk app_icon), asset_id, sort_order (khusus supporting_image). */
    public function assignBranding(AssignBrandingRequest $request, Application $application): JsonResponse
    {
        $data = $request->validated();

        $this->branding->assign(
            $application,
            $data['slot'],
            $data['platform'] ?? null,
            (int) $data['asset_id'],
            (int) ($data['sort_order'] ?? 0)
        );

        return $this->ok($this->payload($application), 'Branding berhasil dipasang.');
    }

    public function removeBranding(Application $application, AppBranding $branding): JsonResponse
    {
        $this->branding->remove($branding);

        return $this->ok($this->payload($application), 'Branding berhasil dilepas.');
    }

    public function clearIcon(Application $application): JsonResponse
    {
        $this->branding->clearIcon($application);

        return $this->ok($this->payload($application->refresh()), 'Ikon aplikasi berhasil dilepas.');
    }

    private function payload(Application $application): array
    {
        $assets    = $application->assets()->latest('id')->get();
        $brandings = $application->brandings()->with('asset')->orderBy('platform')->orderBy('slot')->orderBy('sort_order')->get();
        $icon      = $application->icon;

        return [
            'assets'    => AssetResource::collection($assets)->resolve(),
            'brandings' => $brandings->map(fn($b) => [
                'id'         => $b->id,
                'platform'   => $b->platform->value,
                'slot'       => $b->slot,
                'sort_order' => $b->sort_order,
                'asset'      => $b->asset ? (new AssetResource($b->asset))->resolve() : null,
            ])->values()->all(),
            'app_icon'  => $icon ? (new AssetResource($icon))->resolve() : null,
            'types'     => AppAssetTypes::TYPES,
            'slots'     => AppAssetTypes::SLOTS,
        ];
    }
}
