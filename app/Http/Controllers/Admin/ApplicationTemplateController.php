<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DuplicateTemplateRequest;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Admin\UpdateTemplateRequest;
use App\Models\AppTemplate;
use App\Models\AppTemplateVersion;
use App\Models\Application;
use App\Services\TemplateService;
use App\Support\LayoutSchema;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationTemplateController extends Controller
{
    public function __construct(private readonly TemplateService $service) {}

    public function index(Application $application): View
    {
        $own = $application->templates()
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderBy('name')
            ->get();

        $system = AppTemplate::query()
            ->whereNull('application_id')
            ->where('is_system', true)
            ->where('status', 'active')
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderBy('name')
            ->get();

        $active = [];
        foreach ($application->platformConfigs()->with('template')->get() as $config) {
            $active[$config->platform->value] = $config->template;
        }

        return view('admin.applications.templates.index', [
            'application' => $application,
            'own'         => $own,
            'system'      => $system,
            'active'      => $active,
            'usedIds'     => collect($active)->filter()->map(fn($t) => $t->id)->values()->all(),
        ]);
    }

    public function create(Application $application): View
    {
        return view('admin.applications.templates.create', compact('application'));
    }

    public function store(StoreTemplateRequest $request, Application $application): RedirectResponse
    {
        $template = $this->service->create($application, $request->validated(), $request->user()?->id);

        return redirect()
            ->route('admin.applications.templates.edit', [$application, $template])
            ->with('success', 'Template berhasil dibuat sebagai draft v1.');
    }

    public function edit(Application $application, AppTemplate $template): View
    {
        $versions = $template->versions()->with('creator')->orderByDesc('version_number')->get();
        $working  = $versions->first();

        abort_if($working === null, 404);

        $json = fn($value) => json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $usedBy = $application->platformConfigs()
            ->where('template_id', $template->id)
            ->get()
            ->map(fn($config) => $config->platform->value)
            ->all();

        return view('admin.applications.templates.edit', [
            'application' => $application,
            'template'    => $template,
            'versions'    => $versions,
            'working'     => $working,
            'isDraft'     => $working->status === VersionStatus::Draft,
            'lock'        => $this->service->lockFor($working),
            'layoutJson'  => $json($working->layout_config),
            'themeJson'   => $json($working->theme_config),
            'navJson'     => $json($working->navigation_config),
            'assets'      => $application->assets()->where('type', 'banner')->orderBy('original_name')->get(),
            'usedBy'      => $usedBy,
        ]);
    }

    public function update(UpdateTemplateRequest $request, Application $application, AppTemplate $template): RedirectResponse
    {
        $data    = $request->validated();
        $content = $request->templateContent();

        abort_if($content === null, 422);

        try {
            $version = $this->service->saveDraft(
                $template,
                [
                    'name'             => $data['name'],
                    'description'      => $data['description'] ?? null,
                    'preview_asset_id' => ($data['preview_asset_id'] ?? null) ? (int) $data['preview_asset_id'] : null,
                ],
                $content,
                $data['lock'],
                $data['change_note'] ?? null,
                $request->user()?->id
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.templates.edit', [$application, $template])
            ->with('success', "Draft v{$version->version_number} berhasil disimpan.");
    }

    public function destroy(Application $application, AppTemplate $template): RedirectResponse
    {
        try {
            $this->service->delete($template);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.templates.index', $application)
            ->with('success', 'Template berhasil dihapus.');
    }

    public function toggle(Application $application, AppTemplate $template): RedirectResponse
    {
        try {
            $status = $this->service->toggleStatus($template);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Template sekarang berstatus ' . $status->value . '.');
    }

    public function freeze(Application $application, AppTemplate $template): RedirectResponse
    {
        try {
            $version = $this->service->freeze($application, $template);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Versi v{$version->version_number} dibekukan.");
    }

    public function discard(Application $application, AppTemplate $template): RedirectResponse
    {
        try {
            $this->service->discardDraft($template);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Draft berhasil dibuang.');
    }

    public function restore(Request $request, Application $application, AppTemplate $template, AppTemplateVersion $version): RedirectResponse
    {
        try {
            $draft = $this->service->restore($template, $version, $request->user()?->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Draft v{$draft->version_number} dibuat dari v{$version->version_number}.");
    }

    // ── Rute di bawah ini boleh menyentuh template sistem, jadi tanpa scoped binding ──

    public function duplicateForm(Application $application, AppTemplate $template): View
    {
        $this->ensureAccessible($application, $template);

        return view('admin.applications.templates.duplicate', compact('application', 'template'));
    }

    public function duplicate(DuplicateTemplateRequest $request, Application $application, AppTemplate $template): RedirectResponse
    {
        $data = $request->validated();

        try {
            $copy = $this->service->duplicate($application, $template, $data['key'], $data['name'], $request->user()?->id);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.templates.edit', [$application, $copy])
            ->with('success', 'Template berhasil diduplikat sebagai draft v1.');
    }

    public function activate(Application $application, AppTemplate $template): RedirectResponse
    {
        $this->ensureAccessible($application, $template);

        try {
            $this->service->activate($application, $template);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "\"{$template->name}\" kini dipakai untuk platform {$template->platform->value}. Berlaku ke aplikasi setelah Publish.");
    }

    public function preview(Request $request, Application $application, AppTemplate $template): View
    {
        $this->ensureAccessible($application, $template);

        $versions = $template->versions()->orderByDesc('version_number')->get();

        abort_if($versions->isEmpty(), 404);

        $version = $versions->firstWhere('id', (int) $request->query('version', 0)) ?? $versions->first();
        $pages   = $version->layout_config['pages'] ?? [];

        abort_if($pages === [], 404);

        $page = (string) $request->query('page', 'home');
        if (! isset($pages[$page])) {
            $page = (string) array_key_first($pages);
        }

        $default = $template->platform->value === 'web' ? 'desktop' : 'mobile';
        $bp      = (string) $request->query('bp', $default);
        if (! isset(LayoutSchema::BREAKPOINTS[$bp])) {
            $bp = $default;
        }

        $root = $pages[$page]['root'] ?? null;

        abort_if(! is_array($root), 404);

        return view('admin.applications.templates.preview', [
            'application' => $application,
            'template'    => $template,
            'versions'    => $versions,
            'version'     => $version,
            'pageKeys'    => array_map('strval', array_keys($pages)),
            'page'        => $page,
            'bp'          => $bp,
            'breakpoints' => LayoutSchema::BREAKPOINTS,
            'root'        => $root,
        ]);
    }

    /** Template sistem (tanpa pemilik) atau milik aplikasi ini. Selain itu dianggap tidak ada. */
    private function ensureAccessible(Application $application, AppTemplate $template): void
    {
        abort_unless($template->application_id === null || $template->application_id === $application->id, 404);
    }
}
