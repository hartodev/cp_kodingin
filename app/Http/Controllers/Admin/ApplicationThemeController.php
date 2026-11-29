<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreThemeRequest;
use App\Http\Requests\Admin\UpdateThemeTokensRequest;
use App\Models\AppTheme;
use App\Models\AppThemeVersion;
use App\Models\Application;
use App\Services\ThemeService;
use App\Support\ThemeTokenSchema;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationThemeController extends Controller
{
    public function __construct(private readonly ThemeService $service) {}

    public function index(Application $application): View
    {
        $themes = $application->themes()
            ->with('currentVersion')
            ->orderBy('platform')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.applications.themes.index', compact('application', 'themes'));
    }

    public function create(Application $application): View
    {
        return view('admin.applications.themes.create', compact('application'));
    }

    public function store(StoreThemeRequest $request, Application $application): RedirectResponse
    {
        $theme = $this->service->create($application, $request->validated(), $request->user()?->id);

        return redirect()
            ->route('admin.applications.themes.edit', [$application, $theme])
            ->with('success', 'Tema berhasil dibuat. Silakan atur token desain.');
    }

    public function edit(Application $application, AppTheme $theme): View
    {
        $versions = $theme->versions()->with('creator')->orderByDesc('version_number')->get();
        $working  = $versions->first();

        abort_if($working === null, 404);

        return view('admin.applications.themes.edit', [
            'application' => $application,
            'theme'       => $theme,
            'versions'    => $versions,
            'working'     => $working,
            'isDraft'     => $working->status === VersionStatus::Draft,
            'tokens'      => ThemeTokenSchema::withDefaults($working->tokens ?? []),
            'lock'        => $this->service->lockFor($working),
            'colors'      => ThemeTokenSchema::COLORS,
            'groups'      => ThemeTokenSchema::GROUPS,
        ]);
    }

    public function update(UpdateThemeTokensRequest $request, Application $application, AppTheme $theme): RedirectResponse
    {
        $data = $request->validated();

        try {
            $version = $this->service->saveTokens(
                $theme,
                $data['name'],
                $data['tokens'],
                $data['lock'],
                $data['change_note'] ?? null,
                $request->user()?->id
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.themes.edit', [$application, $theme])
            ->with('success', "Draft v{$version->version_number} berhasil disimpan.");
    }

    public function freeze(Application $application, AppTheme $theme): RedirectResponse
    {
        try {
            $version = $this->service->freeze($theme);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Versi v{$version->version_number} dibekukan.");
    }

    public function discard(Application $application, AppTheme $theme): RedirectResponse
    {
        try {
            $this->service->discardDraft($theme);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Draft berhasil dibuang.');
    }

    public function restore(Request $request, Application $application, AppTheme $theme, AppThemeVersion $version): RedirectResponse
    {
        try {
            $draft = $this->service->restore($theme, $version, $request->user()?->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Draft v{$draft->version_number} dibuat dari v{$version->version_number}.");
    }

    public function makeDefault(Application $application, AppTheme $theme): RedirectResponse
    {
        $this->service->setDefault($theme);

        return back()->with('success', "Tema \"{$theme->name}\" dijadikan default untuk platform {$theme->platform->value}.");
    }

    public function destroy(Application $application, AppTheme $theme): RedirectResponse
    {
        try {
            $this->service->delete($theme);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.applications.themes.index', $application)
            ->with('success', 'Tema berhasil dihapus.');
    }
}
