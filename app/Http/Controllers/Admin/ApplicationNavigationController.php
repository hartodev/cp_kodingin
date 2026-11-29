<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNavigationMenuRequest;
use App\Http\Requests\Admin\UpdateNavigationMenuRequest;
use App\Models\AppNavigationMenu;
use App\Models\Application;
use App\Services\NavigationService;
use App\Support\NavigationSchema;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApplicationNavigationController extends Controller
{
    public function __construct(private readonly NavigationService $service) {}

    public function index(Application $application): View
    {
        $menus = $application->navigationMenus()->orderBy('platform')->orderBy('key')->get();

        return view('admin.applications.navigation.index', [
            'application' => $application,
            'menus'       => $menus,
            'defs'        => NavigationSchema::MENUS,
            'service'     => $this->service,
        ]);
    }

    public function create(Application $application): View
    {
        $used      = $application->navigationMenus()->pluck('key')->all();
        $available = array_diff_key(NavigationSchema::MENUS, array_flip($used));

        return view('admin.applications.navigation.create', compact('application', 'available'));
    }

    public function store(StoreNavigationMenuRequest $request, Application $application): RedirectResponse
    {
        $data = $request->validated();

        $menu = $this->service->create($application, $data['key'], $data['name'], $data['status']);

        return redirect()
            ->route('admin.applications.navigation.edit', [$application, $menu])
            ->with('success', 'Menu berhasil dibuat dengan item awal. Silakan sesuaikan.');
    }

    public function edit(Application $application, AppNavigationMenu $navigationMenu): View
    {
        $def = NavigationSchema::MENUS[$navigationMenu->key] ?? null;

        abort_if($def === null, 404, 'Jenis menu tidak dikenal.');

        return view('admin.applications.navigation.edit', [
            'application' => $application,
            'menu'        => $navigationMenu,
            'def'         => $def,
            'rows'        => $this->service->flatten($navigationMenu->items ?? []),
            'lock'        => $this->service->lockFor($navigationMenu),
            'icons'       => NavigationSchema::ICONS,
            'targetTypes' => NavigationSchema::TARGET_TYPES,
        ]);
    }

    public function update(UpdateNavigationMenuRequest $request, Application $application, AppNavigationMenu $navigationMenu): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->service->update(
                $navigationMenu,
                $data['name'],
                $data['status'],
                array_values($data['items']),
                $data['lock']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.navigation.edit', [$application, $navigationMenu])
            ->with('success', 'Menu berhasil disimpan.');
    }

    public function destroy(Application $application, AppNavigationMenu $navigationMenu): RedirectResponse
    {
        $this->service->delete($navigationMenu);

        return redirect()
            ->route('admin.applications.navigation.index', $application)
            ->with('success', 'Menu berhasil dihapus.');
    }
}
