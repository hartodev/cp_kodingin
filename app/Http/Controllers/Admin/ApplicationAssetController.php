<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAppAssetRequest;
use App\Models\AppAsset;
use App\Models\Application;
use App\Services\AppAssetService;
use App\Support\AppAssetTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApplicationAssetController extends Controller
{
    public function __construct(private readonly AppAssetService $service) {}

    public function index(Application $application): View
    {
        $application->load('icon');

        $assets = $application->assets()->latest('id')->get();

        $brandings = $application->brandings()
            ->with('asset')
            ->orderBy('platform')
            ->orderBy('slot')
            ->orderBy('sort_order')
            ->get();

        return view('admin.applications.assets.index', [
            'application' => $application,
            'assets'      => $assets,
            'brandings'   => $brandings,
            'types'       => AppAssetTypes::TYPES,
            'slots'       => AppAssetTypes::SLOTS,
        ]);
    }

    public function store(StoreAppAssetRequest $request, Application $application): RedirectResponse
    {
        [$asset, $duplicate] = $this->service->upload(
            $application,
            $request->validated('type'),
            $request->file('file'),
            $request->user()?->id
        );

        $redirect = redirect()->route('admin.applications.assets.index', $application);

        return $duplicate
            ? $redirect->with('info', 'File yang sama sudah pernah diunggah, asset lama dipakai kembali.')
            : $redirect->with('success', 'Asset berhasil diunggah.');
    }

    public function destroy(Application $application, AppAsset $asset): RedirectResponse
    {
        $reasons  = $this->service->usageReasons($asset);
        $redirect = redirect()->route('admin.applications.assets.index', $application);

        if ($reasons !== []) {
            return $redirect->with('error', 'Asset tidak dapat dihapus karena ' . implode(' dan ', $reasons) . '. Lepas dulu pemasangannya.');
        }

        $this->service->delete($asset);

        return $redirect->with('success', 'Asset berhasil dihapus.');
    }
}
