<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\SaveDataSourceRequest;
use App\Http\Resources\Api\DataSourceResource;
use App\Models\AppDataSource;
use App\Models\Application;
use App\Services\DataSourceService;
use Illuminate\Http\JsonResponse;

class DataSourceController extends ApiController
{
    public function __construct(private readonly DataSourceService $service) {}

    public function index(Application $application): JsonResponse
    {
        $items = $application->dataSources()->orderBy('key')->get();

        return $this->ok(DataSourceResource::collection($items)->resolve());
    }

    /** Isian: key, name, endpoint, method, params (teks "nama:tipe" per baris), cache_ttl, status. requires_auth ditentukan otomatis oleh endpoint. */
    public function store(SaveDataSourceRequest $request, Application $application): JsonResponse
    {
        $dataSource = $this->service->create($application, $request->dataSourceAttributes());

        return $this->created($this->present($dataSource), 'Data source berhasil dibuat.');
    }

    public function show(Application $application, AppDataSource $dataSource): JsonResponse
    {
        return $this->ok($this->present($dataSource));
    }

    public function update(SaveDataSourceRequest $request, Application $application, AppDataSource $dataSource): JsonResponse
    {
        $this->service->update($dataSource, $request->dataSourceAttributes());

        return $this->ok($this->present($dataSource->refresh()), 'Data source berhasil diperbarui.');
    }

    public function destroy(Application $application, AppDataSource $dataSource): JsonResponse
    {
        $this->service->delete($dataSource);

        return $this->ok(null, 'Data source berhasil dihapus.');
    }

    private function present(AppDataSource $dataSource): array
    {
        $lines = [];

        foreach ($dataSource->params_schema['properties'] ?? [] as $name => $spec) {
            $lines[] = $name . ':' . ($spec['type'] ?? 'string');
        }

        return (new DataSourceResource($dataSource))->resolve() + ['params' => implode("\n", $lines)];
    }
}
