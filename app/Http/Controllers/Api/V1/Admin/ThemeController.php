<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\StoreThemeRequest;
use App\Http\Requests\Admin\UpdateThemeTokensRequest;
use App\Http\Resources\Api\ThemeResource;
use App\Http\Resources\Api\VersionResource;
use App\Models\AppTheme;
use App\Models\AppThemeVersion;
use App\Models\Application;
use App\Services\ThemeService;
use App\Support\ThemeTokenSchema;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThemeController extends ApiController
{
    public function __construct(private readonly ThemeService $service) {}

    public function index(Application $application): JsonResponse
    {
        $themes = $application->themes()
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return $this->ok(ThemeResource::collection($themes)->resolve());
    }

    public function store(StoreThemeRequest $request, Application $application): JsonResponse
    {
        $theme = $this->service->create($application, $request->validated(), $this->userId($request));

        return $this->created($this->detail($theme), 'Tema berhasil dibuat sebagai draft v1.');
    }

    public function show(Application $application, AppTheme $theme): JsonResponse
    {
        return $this->ok($this->detail($theme));
    }

    /** Isian: name, tokens (struktur sama dengan working_version.tokens), lock, change_note. */
    public function update(UpdateThemeTokensRequest $request, Application $application, AppTheme $theme): JsonResponse
    {
        $data = $request->validated();

        try {
            $this->service->saveTokens(
                $theme,
                $data['name'],
                $data['tokens'],
                $data['lock'],
                $data['change_note'] ?? null,
                $this->userId($request)
            );
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok($this->detail($theme), 'Tema berhasil disimpan.');
    }

    public function freeze(Application $application, AppTheme $theme): JsonResponse
    {
        return $this->act(fn() => $this->service->freeze($theme), $theme, 'Versi tema dibekukan.');
    }

    public function discard(Application $application, AppTheme $theme): JsonResponse
    {
        return $this->act(fn() => $this->service->discardDraft($theme), $theme, 'Draft tema dibuang.');
    }

    public function restore(Request $request, Application $application, AppTheme $theme, AppThemeVersion $version): JsonResponse
    {
        return $this->act(fn() => $this->service->restore($theme, $version, $this->userId($request)), $theme, 'Versi dipulihkan sebagai draft baru.');
    }

    public function makeDefault(Application $application, AppTheme $theme): JsonResponse
    {
        return $this->act(fn() => $this->service->setDefault($theme), $theme, 'Tema dijadikan default.');
    }

    public function destroy(Application $application, AppTheme $theme): JsonResponse
    {
        try {
            $this->service->delete($theme);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok(null, 'Tema berhasil dihapus.');
    }

    // ─────────────────────────── pembantu ───────────────────────────

    private function act(callable $action, AppTheme $theme, string $message): JsonResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 409);
        }

        return $this->ok($this->detail($theme), $message);
    }

    private function detail(AppTheme $theme): array
    {
        $theme    = $theme->fresh('currentVersion') ?? $theme;
        $versions = $theme->versions()->with('creator')->orderByDesc('version_number')->get();
        $working  = $versions->first();

        abort_if($working === null, 404);

        return (new ThemeResource($theme))->resolve() + [
            'versions'        => VersionResource::collection($versions)->resolve(),
            'working_version' => [
                'id'             => $working->id,
                'version_number' => $working->version_number,
                'status'         => $working->status->value,
                'is_draft'       => $working->status->value === 'draft',
                'tokens'         => ThemeTokenSchema::withDefaults($working->tokens ?? []),
                'lock'           => $this->service->lockFor($working),
            ],
        ];
    }
}
