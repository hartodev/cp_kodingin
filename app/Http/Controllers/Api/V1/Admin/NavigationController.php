<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\StoreNavigationMenuRequest;
use App\Http\Requests\Admin\UpdateNavigationMenuRequest;
use App\Http\Resources\Api\NavigationMenuResource;
use App\Models\AppNavigationMenu;
use App\Models\Application;
use App\Services\NavigationService;
use App\Support\NavigationSchema;
use DomainException;
use Illuminate\Http\JsonResponse;

class NavigationController extends ApiController
{
    public function __construct(private readonly NavigationService $service) {}

    public function index(Application $application): JsonResponse
    {
        $menus = $application->navigationMenus()->orderBy('platform')->orderBy('key')->get();
        $used  = $menus->pluck('key')->all();

        $available = collect(NavigationSchema::MENUS)
            ->except($used)
            ->map(fn($definition, $key) => ['key' => $key] + $definition)
            ->values()
            ->all();

        return $this->ok([
            'menus'     => NavigationMenuResource::collection($menus)->resolve(),
            'available' => $available,
        ]);
    }

    public function store(StoreNavigationMenuRequest $request, Application $application): JsonResponse
    {
        $data = $request->validated();
        $menu = $this->service->create($application, $data['key'], $data['name'], $data['status']);

        return $this->created($this->detail($menu), 'Menu berhasil dibuat dengan item awal.');
    }

    public function show(Application $application, AppNavigationMenu $navigationMenu): JsonResponse
    {
        return $this->ok($this->detail($navigationMenu));
    }

    /**
     * items berupa baris datar: {id, label, icon, type, value, visible, level}. level 0 = utama,
     * 1 = sub-menu dari baris level 0 tepat di atasnya. Kirim lock yang diterima dari show.
     */
    public function update(UpdateNavigationMenuRequest $request, Application $application, AppNavigationMenu $navigationMenu): JsonResponse
    {
        $data = $request->validated();

        try {
            $menu = $this->service->update($navigationMenu, $data['name'], $data['status'], array_values($data['items']), $data['lock']);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok($this->detail($menu->fresh()), 'Menu berhasil disimpan.');
    }

    public function destroy(Application $application, AppNavigationMenu $navigationMenu): JsonResponse
    {
        $this->service->delete($navigationMenu);

        return $this->ok(null, 'Menu berhasil dihapus.');
    }

    private function detail(AppNavigationMenu $menu): array
    {
        return (new NavigationMenuResource($menu))->resolve() + [
            'rows'       => $this->service->flatten($menu->items ?? []),
            'lock'       => $this->service->lockFor($menu),
            'definition' => NavigationSchema::MENUS[$menu->key] ?? null,
        ];
    }
}
