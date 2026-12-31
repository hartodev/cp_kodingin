<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\BrandSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Sinkron brand dari Pengaturan ke aplikasi Dynamic Platform (W2.2).
 * Rute ada di grup permission:aplikasi.kelola.
 */
class ApplicationBrandSyncController extends Controller
{
    public function __construct(private readonly BrandSyncService $service) {}

    public function show(Application $application): View
    {
        return view('admin.applications.brand-sync.show', [
            'application' => $application,
            'plan' => $this->service->plan($application),
        ]);
    }

    public function run(Request $request, Application $application): RedirectResponse
    {
        $opts = $request->validate([
            'identity' => 'nullable|boolean',
            'assets' => 'nullable|boolean',
            'theme' => 'nullable|boolean',
            'freeze' => 'nullable|boolean',
            'publish' => 'nullable|boolean',
        ]);

        $options = [];
        foreach (['identity', 'assets', 'theme', 'freeze', 'publish'] as $key) {
            $options[$key] = (bool) ($opts[$key] ?? false);
        }

        try {
            $result = $this->service->sync($application, $options, $request->user()?->id);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Sinkron gagal: ' . $e->getMessage());
        }

        $message = $result['changes'] === []
            ? 'Tidak ada yang perlu diubah: aplikasi sudah sama dengan Pengaturan.'
            : count($result['changes']) . ' perubahan diterapkan.';

        return redirect()->route('admin.applications.brand-sync.show', $application)
            ->with('success', $message)
            ->with('brand_sync_result', $result);
    }
}