<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RecordStatus;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\DuplicateLayoutRequest;
use App\Http\Requests\Admin\StoreLayoutRequest;
use App\Http\Resources\Api\LayoutResource;
use App\Http\Resources\Api\VersionResource;
use App\Models\AppLayout;
use App\Models\AppLayoutVersion;
use App\Models\AppTemplate;
use App\Models\Application;
use App\Services\LayoutService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LayoutController extends ApiController
{
    public function __construct(private readonly LayoutService $service) {}

    public function index(Application $application): JsonResponse
    {
        $layouts = $application->layouts()->with('currentVersion')->orderBy('platform')->orderBy('page_key')->get();

        return $this->ok(LayoutResource::collection($layouts)->resolve());
    }

    /** Halaman template yang dapat disalin saat membuat layout baru (isian "source"). */
    public function sources(Application $application): JsonResponse
    {
        $sources = AppTemplate::query()
            ->where(fn($q) => $q->whereNull('application_id')->orWhere('application_id', $application->id))
            ->where('status', RecordStatus::Active->value)
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderBy('name')
            ->get()
            ->flatMap(function (AppTemplate $template) {
                $pages = array_keys($template->currentVersion?->layout_config['pages'] ?? []);

                return collect($pages)->map(fn($page) => [
                    'value'    => $template->id . ':' . $page,
                    'label'    => "{$template->name} / {$page}",
                    'platform' => $template->platform->value,
                ]);
            })
            ->values()
            ->all();

        return $this->ok($sources);
    }

    /** Isian: platform, page_key, name, source (opsional, "idTemplate:pageKey"). */
    public function store(StoreLayoutRequest $request, Application $application): JsonResponse
    {
        $data = $request->validated();

        try {
            $structure = ! empty($data['source'])
                ? $this->service->structureFromTemplate($application, $data['platform'], $data['source'])
                : null;

            $layout = $this->service->create($application, $data, $structure, $this->userId($request));
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->created($this->detail($application, $layout), 'Layout dibuat sebagai draft v1.');
    }

    public function show(Application $application, AppLayout $layout): JsonResponse
    {
        return $this->ok($this->detail($application, $layout));
    }

    /**
     * Simpan draft. Draft boleh berisi masalah (dikembalikan di data.issues); hanya pembekuan
     * yang mewajibkan lolos validasi penuh.
     */
    public function save(Request $request, Application $application, AppLayout $layout): JsonResponse
    {
        $data = $request->validate([
            'structure'   => ['required', 'array'],
            'lock'        => ['required', 'string'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ]);

        $structure = $data['structure'];

        if (strlen((string) json_encode($structure)) > 400000) {
            throw ValidationException::withMessages(['structure' => 'Ukuran layout terlalu besar (maksimal sekitar 400 KB).']);
        }

        if (! isset($structure['root']) || ! is_array($structure['root'])) {
            throw ValidationException::withMessages(['structure' => 'Dokumen layout harus memuat node root.']);
        }

        $issues = $this->issues($application, $layout, $structure);

        try {
            $version = $this->service->saveDraft($layout, $structure, $data['lock'], $data['change_note'] ?? null, $this->userId($request));
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        $version = $version->fresh();

        return $this->ok([
            'version_number' => $version->version_number,
            'lock'           => $this->service->lockFor($version),
            'issues'         => $issues,
        ], "Draft v{$version->version_number} disimpan." . ($issues ? ' Ada ' . count($issues) . ' masalah yang perlu diperbaiki sebelum dibekukan.' : ''));
    }

    public function duplicate(DuplicateLayoutRequest $request, Application $application, AppLayout $layout): JsonResponse
    {
        $data = $request->validated();

        try {
            $copy = $this->service->duplicate($application, $layout, $data['page_key'], $data['name'], $this->userId($request));
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->created($this->detail($application, $copy), 'Layout berhasil diduplikat sebagai draft v1.');
    }

    public function toggle(Application $application, AppLayout $layout): JsonResponse
    {
        return $this->act($application, $layout, fn() => $this->service->toggleStatus($layout), 'Status layout diubah.');
    }

    public function freeze(Application $application, AppLayout $layout): JsonResponse
    {
        return $this->act($application, $layout, fn() => $this->service->freeze($application, $layout), 'Versi layout dibekukan.');
    }

    public function discard(Application $application, AppLayout $layout): JsonResponse
    {
        return $this->act($application, $layout, fn() => $this->service->discardDraft($layout), 'Draft layout dibuang.');
    }

    public function restore(Request $request, Application $application, AppLayout $layout, AppLayoutVersion $version): JsonResponse
    {
        return $this->act($application, $layout, fn() => $this->service->restore($layout, $version, $this->userId($request)), 'Versi dipulihkan sebagai draft baru.');
    }

    public function destroy(Application $application, AppLayout $layout): JsonResponse
    {
        $this->service->delete($layout);

        return $this->ok(null, 'Layout berhasil dihapus.');
    }

    // ─────────────────────────── pembantu ───────────────────────────

    private function act(Application $application, AppLayout $layout, callable $action, string $message): JsonResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok($this->detail($application, $layout), $message);
    }

    /** @return array<int, array{path:string, message:string}> */
    private function issues(Application $application, AppLayout $layout, array $structure): array
    {
        return collect($this->service->validateStructure($application, $layout, $structure)['errors'])
            ->map(fn($message, $path) => ['path' => (string) $path, 'message' => $message])
            ->values()
            ->all();
    }

    private function detail(Application $application, AppLayout $layout): array
    {
        $layout   = $layout->fresh('currentVersion') ?? $layout;
        $versions = $layout->versions()->with('creator')->orderByDesc('version_number')->get();
        $working  = $versions->first();

        abort_if($working === null, 404);

        $structure = (is_array($working->structure) && isset($working->structure['root']))
            ? $working->structure
            : $this->service->blankStructure();

        return (new LayoutResource($layout))->resolve() + [
            'versions'        => VersionResource::collection($versions)->resolve(),
            'working_version' => [
                'id'             => $working->id,
                'version_number' => $working->version_number,
                'status'         => $working->status->value,
                'is_draft'       => $working->status->value === 'draft',
                'structure'      => $structure,
                'lock'           => $this->service->lockFor($working),
                'issues'         => $this->issues($application, $layout, $structure),
            ],
        ];
    }
}
