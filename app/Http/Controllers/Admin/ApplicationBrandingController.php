<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignBrandingRequest;
use App\Models\AppBranding;
use App\Models\Application;
use App\Services\AppBrandingService;
use Illuminate\Http\RedirectResponse;

class ApplicationBrandingController extends Controller
{
    public function __construct(private readonly AppBrandingService $service) {}

    public function store(AssignBrandingRequest $request, Application $application): RedirectResponse
    {
        $data = $request->validated();

        $this->service->assign(
            $application,
            $data['slot'],
            $data['platform'] ?? null,
            (int) $data['asset_id'],
            (int) ($data['sort_order'] ?? 0)
        );

        return redirect()
            ->route('admin.applications.assets.index', $application)
            ->with('success', 'Branding berhasil dipasang.');
    }

    public function destroy(Application $application, AppBranding $branding): RedirectResponse
    {
        $this->service->remove($branding);

        return redirect()
            ->route('admin.applications.assets.index', $application)
            ->with('success', 'Branding berhasil dilepas.');
    }

    public function clearIcon(Application $application): RedirectResponse
    {
        $this->service->clearIcon($application);

        return redirect()
            ->route('admin.applications.assets.index', $application)
            ->with('success', 'Ikon aplikasi berhasil dilepas.');
    }
}
