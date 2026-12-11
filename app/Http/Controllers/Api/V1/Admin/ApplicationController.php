<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\StoreApplicationRequest;
use App\Http\Requests\Admin\UpdateApplicationRequest;
use App\Http\Resources\Api\ApplicationResource;
use App\Models\Application;
use App\Services\ApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends ApiController
{
    public function __construct(private readonly ApplicationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $q       = trim((string) $request->query('q', ''));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $paginator = Application::query()
            ->with('platformConfigs')
            ->when($q !== '', fn($query) => $query->where(
                fn($w) => $w->where('name', 'like', "%{$q}%")->orWhere('key', 'like', "%{$q}%")
            ))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($paginator, ApplicationResource::class);
    }

    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $application = $this->service->create($request->validated());

        return $this->created($this->present($application), 'Aplikasi berhasil dibuat.');
    }

    public function show(Application $application): JsonResponse
    {
        return $this->ok($this->present($application));
    }

    public function update(UpdateApplicationRequest $request, Application $application): JsonResponse
    {
        $this->service->update($application, $request->validated());

        return $this->ok($this->present($application->refresh()), 'Aplikasi berhasil diperbarui.');
    }

    public function destroy(Application $application): JsonResponse
    {
        $this->service->delete($application);

        return $this->ok(null, 'Aplikasi berhasil dihapus.');
    }

    private function present(Application $application): array
    {
        return (new ApplicationResource($application->load('platformConfigs')))->resolve();
    }
}
