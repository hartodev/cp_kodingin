<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDataSourceRequest;
use App\Models\AppDataSource;
use App\Models\Application;
use App\Services\DataSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApplicationDataSourceController extends Controller
{
    public function __construct(private readonly DataSourceService $service) {}

    public function index(Application $application): View
    {
        $dataSources = $application->dataSources()->orderBy('key')->get();

        return view('admin.applications.data-sources.index', compact('application', 'dataSources'));
    }

    public function create(Application $application): View
    {
        return view('admin.applications.data-sources.create', compact('application'));
    }

    public function store(SaveDataSourceRequest $request, Application $application): RedirectResponse
    {
        $this->service->create($application, $request->dataSourceAttributes());

        return redirect()
            ->route('admin.applications.data-sources.index', $application)
            ->with('success', 'Data source berhasil dibuat.');
    }

    public function edit(Application $application, AppDataSource $dataSource): View
    {
        return view('admin.applications.data-sources.edit', [
            'application' => $application,
            'dataSource'  => $dataSource,
            'paramsText'  => $this->paramsText($dataSource),
        ]);
    }

    public function update(SaveDataSourceRequest $request, Application $application, AppDataSource $dataSource): RedirectResponse
    {
        $this->service->update($dataSource, $request->dataSourceAttributes());

        return redirect()
            ->route('admin.applications.data-sources.index', $application)
            ->with('success', 'Data source berhasil diperbarui.');
    }

    public function destroy(Application $application, AppDataSource $dataSource): RedirectResponse
    {
        $this->service->delete($dataSource);

        return redirect()
            ->route('admin.applications.data-sources.index', $application)
            ->with('success', 'Data source berhasil dihapus.');
    }

    private function paramsText(AppDataSource $dataSource): string
    {
        $lines = [];

        foreach ($dataSource->params_schema['properties'] ?? [] as $name => $spec) {
            $lines[] = $name . ':' . ($spec['type'] ?? 'string');
        }

        return implode("\n", $lines);
    }
}
