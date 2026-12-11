<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RecordStatus;
use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DuplicateLayoutRequest;
use App\Http\Requests\Admin\SaveLayoutRequest;
use App\Http\Requests\Admin\StoreLayoutRequest;
use App\Models\AppComponentDefinition;
use App\Models\AppLayout;
use App\Models\AppLayoutVersion;
use App\Models\AppTemplate;
use App\Models\Application;
use App\Services\LayoutService;
use App\Support\LayoutSchema;
use App\Support\NavigationSchema;
use App\Support\ThemeTokenSchema;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationLayoutController extends Controller
{
    public function __construct(private readonly LayoutService $service) {}

    public function index(Application $application): View
    {
        $layouts = $application->layouts()
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderBy('page_key')
            ->get();

        return view('admin.applications.layouts.index', compact('application', 'layouts'));
    }

    public function create(Application $application): View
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
            ->values();

        return view('admin.applications.layouts.create', compact('application', 'sources'));
    }

    public function store(StoreLayoutRequest $request, Application $application): RedirectResponse
    {
        $data = $request->validated();

        try {
            $structure = ! empty($data['source'])
                ? $this->service->structureFromTemplate($application, $data['platform'], $data['source'])
                : null;

            $layout = $this->service->create($application, $data, $structure, $request->user()?->id);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.layouts.builder', [$application, $layout])
            ->with('success', 'Layout dibuat sebagai draft v1.');
    }

    public function builder(Application $application, AppLayout $layout): View
    {
        $versions = $layout->versions()->with('creator')->orderByDesc('version_number')->get();
        $working  = $versions->first();

        abort_if($working === null, 404);

        $platform  = $layout->platform->value;
        $structure = (is_array($working->structure) && isset($working->structure['root']))
            ? $working->structure
            : $this->service->blankStructure();

        $components = AppComponentDefinition::query()
            ->where('status', '!=', RecordStatus::Inactive->value)
            ->orderBy('category')
            ->orderBy('key')
            ->get()
            ->filter(fn(AppComponentDefinition $d) => in_array($platform, $d->platforms ?? [], true))
            ->mapWithKeys(fn(AppComponentDefinition $d) => [$d->key => [
                'key'          => $d->key,
                'name'         => $d->name,
                'description'  => $d->description,
                'category'     => $d->category,
                'is_container' => (bool) $d->is_container,
                'status'       => $d->status->value,
                'schema'       => $d->properties_schema,
                'defaults'     => $d->default_config,
            ]])
            ->all();

        $platformConfig = $application->platformConfigs()
            ->where('platform', $platform)
            ->with('template.currentVersion')
            ->first();

        $pageKeys = collect(array_keys($platformConfig?->template?->currentVersion?->layout_config['pages'] ?? []))
            ->merge($application->layouts()->where('platform', $platform)->pluck('page_key'))
            ->map(fn($key) => (string) $key)
            ->unique()
            ->values()
            ->all();

        $issues = collect($this->service->validateStructure($application, $layout, $structure)['errors'])
            ->map(fn($message, $path) => ['path' => (string) $path, 'message' => $message])
            ->values()
            ->all();

        $config = [
            'saveUrl'     => route('admin.applications.layouts.save', [$application, $layout]),
            'csrf'        => csrf_token(),
            'structure'   => $structure,
            'lock'        => $this->service->lockFor($working),
            'isDraft'     => $working->status === VersionStatus::Draft,
            'platform'    => $platform,
            'defaultBp'   => $platform === 'web' ? 'desktop' : 'mobile',
            'breakpoints' => LayoutSchema::BREAKPOINTS,
            'limits'      => ['depth' => LayoutSchema::MAX_DEPTH, 'nodes' => LayoutSchema::MAX_NODES, 'children' => LayoutSchema::MAX_CHILDREN],
            'components'  => $components,
            'categories'  => ComponentController::CATEGORIES,
            'icons'       => NavigationSchema::ICONS,
            'tokens'      => ThemeTokenSchema::COLORS,
            'tokenColors' => ThemeTokenSchema::LIGHT_COLORS,
            'dataSources' => $application->dataSources()
                ->where('status', RecordStatus::Active->value)
                ->orderBy('key')
                ->get()
                ->map(fn($d) => ['key' => $d->key, 'name' => $d->name, 'method' => $d->method])
                ->values()
                ->all(),
            'assets'      => $application->assets()
                ->orderBy('original_name')
                ->get()
                ->map(fn($a) => ['id' => $a->id, 'name' => $a->original_name, 'type' => $a->type])
                ->values()
                ->all(),
            'pageKeys'    => $pageKeys,
            'issues'      => $issues,
        ];

        return view('admin.applications.layouts.builder', [
            'application' => $application,
            'layout'      => $layout,
            'versions'    => $versions,
            'working'     => $working,
            'isDraft'     => $working->status === VersionStatus::Draft,
            'config'      => $config,
        ]);
    }

    /** Dipanggil AJAX oleh Builder. */
    public function save(SaveLayoutRequest $request, Application $application, AppLayout $layout): JsonResponse
    {
        $data = $request->validated();

        try {
            $version = $this->service->saveDraft(
                $layout,
                $request->structure(),
                $data['lock'],
                $data['change_note'] ?? null,
                $request->user()?->id
            );
        } catch (DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'issues' => []], 409);
        }

        $issues = $request->issues();

        return response()->json([
            'ok'      => true,
            'message' => "Draft v{$version->version_number} disimpan." . ($issues ? ' Ada ' . count($issues) . ' masalah yang perlu diperbaiki sebelum dibekukan.' : ''),
            'version' => $version->version_number,
            'lock'    => $this->service->lockFor($version),
            'issues'  => $issues,
        ]);
    }

    public function preview(Request $request, Application $application, AppLayout $layout): View
    {
        $versions = $layout->versions()->orderByDesc('version_number')->get();

        abort_if($versions->isEmpty(), 404);

        $version = $versions->firstWhere('id', (int) $request->query('version', 0)) ?? $versions->first();

        $default = $layout->platform->value === 'web' ? 'desktop' : 'mobile';
        $bp      = (string) $request->query('bp', $default);
        if (! isset(LayoutSchema::BREAKPOINTS[$bp])) {
            $bp = $default;
        }

        $root = $version->structure['root'] ?? null;

        abort_if(! is_array($root), 404);

        return view('admin.applications.layouts.preview', [
            'application' => $application,
            'layout'      => $layout,
            'versions'    => $versions,
            'version'     => $version,
            'bp'          => $bp,
            'breakpoints' => LayoutSchema::BREAKPOINTS,
            'root'        => $root,
        ]);
    }

    public function duplicateForm(Application $application, AppLayout $layout): View
    {
        return view('admin.applications.layouts.duplicate', compact('application', 'layout'));
    }

    public function duplicate(DuplicateLayoutRequest $request, Application $application, AppLayout $layout): RedirectResponse
    {
        $data = $request->validated();

        try {
            $copy = $this->service->duplicate($application, $layout, $data['page_key'], $data['name'], $request->user()?->id);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.layouts.builder', [$application, $copy])
            ->with('success', 'Layout berhasil diduplikat sebagai draft v1.');
    }

    public function toggle(Application $application, AppLayout $layout): RedirectResponse
    {
        $status = $this->service->toggleStatus($layout);

        return back()->with('success', 'Layout sekarang berstatus ' . $status->value . '.');
    }

    public function freeze(Application $application, AppLayout $layout): RedirectResponse
    {
        try {
            $version = $this->service->freeze($application, $layout);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Versi v{$version->version_number} dibekukan.");
    }

    public function discard(Application $application, AppLayout $layout): RedirectResponse
    {
        try {
            $this->service->discardDraft($layout);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Draft berhasil dibuang.');
    }

    public function restore(Request $request, Application $application, AppLayout $layout, AppLayoutVersion $version): RedirectResponse
    {
        try {
            $draft = $this->service->restore($layout, $version, $request->user()?->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Draft v{$draft->version_number} dibuat dari v{$version->version_number}.");
    }

    public function destroy(Application $application, AppLayout $layout): RedirectResponse
    {
        $this->service->delete($layout);

        return redirect()
            ->route('admin.applications.layouts.index', $application)
            ->with('success', 'Layout berhasil dihapus.');
    }
}
