<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\DuplicateTemplateRequest;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Api\UpdateTemplateApiRequest;
use App\Http\Resources\Api\TemplateResource;
use App\Http\Resources\Api\VersionResource;
use App\Models\AppTemplate;
use App\Models\AppTemplateVersion;
use App\Models\Application;
use App\Services\TemplateService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateController extends ApiController
{
    public function __construct(private readonly TemplateService $service) {}

    public function index(Application $application): JsonResponse
    {
        $own = $application->templates()->with('currentVersion')->orderBy('platform')->orderBy('name')->get();

        $system = AppTemplate::query()
            ->whereNull('application_id')
            ->where('is_system', true)
            ->where('status', 'active')
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderBy('name')
            ->get();

        $active = ['mobile' => null, 'web' => null];

        foreach ($application->platformConfigs()->get() as $config) {
            $active[$config->platform->value] = $config->template_id;
        }

        return $this->ok([
            'own'                  => TemplateResource::collection($own)->resolve(),
            'system'               => TemplateResource::collection($system)->resolve(),
            'active_template_ids'  => $active,
        ]);
    }

    public function store(StoreTemplateRequest $request, Application $application): JsonResponse
    {
        $template = $this->service->create($application, $request->validated(), $this->userId($request));

        return $this->created($this->detail($application, $template), 'Template dibuat sebagai draft v1.');
    }

    /** Boleh untuk template sistem maupun milik aplikasi ini. */
    public function show(Application $application, AppTemplate $template): JsonResponse
    {
        $this->ensureAccessible($application, $template);

        return $this->ok($this->detail($application, $template));
    }

    /** layout_config, theme_config, navigation_config dikirim sebagai objek JSON, bersama lock dari show. */
    public function update(UpdateTemplateApiRequest $request, Application $application, AppTemplate $template): JsonResponse
    {
        $data    = $request->validated();
        $content = $request->templateContent();

        abort_if($content === null, 422);

        try {
            $this->service->saveDraft(
                $template,
                [
                    'name'             => $data['name'],
                    'description'      => $data['description'] ?? null,
                    'preview_asset_id' => ($data['preview_asset_id'] ?? null) ? (int) $data['preview_asset_id'] : null,
                ],
                $content,
                $data['lock'],
                $data['change_note'] ?? null,
                $this->userId($request)
            );
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok($this->detail($application, $template), 'Draft template disimpan.');
    }

    public function duplicate(DuplicateTemplateRequest $request, Application $application, AppTemplate $template): JsonResponse
    {
        $this->ensureAccessible($application, $template);

        $data = $request->validated();

        try {
            $copy = $this->service->duplicate($application, $template, $data['key'], $data['name'], $this->userId($request));
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->created($this->detail($application, $copy), 'Template berhasil diduplikat sebagai draft v1.');
    }

    public function freeze(Application $application, AppTemplate $template): JsonResponse
    {
        return $this->act($application, $template, fn() => $this->service->freeze($application, $template), 'Versi template dibekukan.');
    }

    public function discard(Application $application, AppTemplate $template): JsonResponse
    {
        return $this->act($application, $template, fn() => $this->service->discardDraft($template), 'Draft template dibuang.');
    }

    public function restore(Request $request, Application $application, AppTemplate $template, AppTemplateVersion $version): JsonResponse
    {
        return $this->act($application, $template, fn() => $this->service->restore($template, $version, $this->userId($request)), 'Versi dipulihkan sebagai draft baru.');
    }

    public function toggle(Application $application, AppTemplate $template): JsonResponse
    {
        return $this->act($application, $template, fn() => $this->service->toggleStatus($template), 'Status template diubah.');
    }

    /** Pilih template ini untuk platformnya. Berlaku ke aplikasi setelah Publish. */
    public function activate(Application $application, AppTemplate $template): JsonResponse
    {
        $this->ensureAccessible($application, $template);

        return $this->act($application, $template, fn() => $this->service->activate($application, $template), 'Template dipilih untuk platformnya. Berlaku setelah Publish.');
    }

    public function destroy(Application $application, AppTemplate $template): JsonResponse
    {
        try {
            $this->service->delete($template);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok(null, 'Template berhasil dihapus.');
    }

    // ─────────────────────────── pembantu ───────────────────────────

    private function act(Application $application, AppTemplate $template, callable $action, string $message): JsonResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok($this->detail($application, $template), $message);
    }

    /** Template sistem (tanpa pemilik) atau milik aplikasi ini. Selain itu dianggap tidak ada. */
    private function ensureAccessible(Application $application, AppTemplate $template): void
    {
        abort_unless($template->application_id === null || $template->application_id === $application->id, 404);
    }

    private function detail(Application $application, AppTemplate $template): array
    {
        $template = $template->fresh('currentVersion') ?? $template;
        $versions = $template->versions()->with('creator')->orderByDesc('version_number')->get();
        $working  = $versions->first();

        abort_if($working === null, 404);

        $usedBy = $application->platformConfigs()
            ->where('template_id', $template->id)
            ->get()
            ->map(fn($config) => $config->platform->value)
            ->all();

        return (new TemplateResource($template))->resolve() + [
            'used_by'         => $usedBy,
            'versions'        => VersionResource::collection($versions)->resolve(),
            'working_version' => [
                'id'                   => $working->id,
                'version_number'       => $working->version_number,
                'status'               => $working->status->value,
                'is_draft'             => $working->status->value === 'draft',
                'supported_components' => $working->supported_components ?? [],
                'layout_config'        => $working->layout_config,
                'theme_config'         => $working->theme_config,
                'navigation_config'    => $working->navigation_config,
                'lock'                 => $this->service->lockFor($working),
            ],
        ];
    }
}
