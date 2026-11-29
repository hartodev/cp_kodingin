<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreApplicationRequest;
use App\Http\Requests\Admin\UpdateApplicationRequest;
use App\Models\Application;
use App\Services\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $service) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $applications = Application::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('key', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.applications.index', compact('applications', 'q'));
    }

    public function create(): View
    {
        return view('admin.applications.create');
    }

    public function store(StoreApplicationRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()
            ->route('admin.applications.index')
            ->with('success', 'Aplikasi berhasil dibuat.');
    }

    public function edit(Application $application): View
    {
        return view('admin.applications.edit', compact('application'));
    }

    public function update(UpdateApplicationRequest $request, Application $application): RedirectResponse
    {
        $this->service->update($application, $request->validated());

        return redirect()
            ->route('admin.applications.index')
            ->with('success', 'Aplikasi berhasil diperbarui.');
    }

    public function destroy(Application $application): RedirectResponse
    {
        $this->service->delete($application);

        return redirect()
            ->route('admin.applications.index')
            ->with('success', 'Aplikasi berhasil dihapus.');
    }
}
