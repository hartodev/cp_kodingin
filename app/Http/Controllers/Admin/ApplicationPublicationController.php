<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppConfigPublication;
use App\Models\Application;
use App\Services\PublicationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Halaman admin "Publikasi": periksa lalu publikasikan konfigurasi aplikasi (mobile / web)
 * langsung dari panel admin, tanpa perintah artisan.
 *
 *   GET  /admin/applications/{application}/publications
 *   POST /admin/applications/{application}/publications/{platform}/publish
 *   POST /admin/applications/{application}/publications/{publication}/rollback
 */
class ApplicationPublicationController extends Controller
{
    private const PLATFORMS = ['mobile' => 'Mobile (Flutter)', 'web' => 'Web'];

    public function __construct(private readonly PublicationService $service) {}

    public function index(Application $application): View
    {
        $platforms = [];

        foreach (self::PLATFORMS as $platform => $label) {
            $config = $application->platformConfigs()
                ->where('platform', $platform)
                ->with('activePublication.publisher')
                ->first();

            $preview = $this->service->preview($application, $platform);

            $history = $application->publications()
                ->where('platform', $platform)
                ->select(['id', 'application_id', 'platform', 'version_number', 'action', 'published_by', 'published_at', 'change_note', 'created_at'])
                ->with('publisher:id,name')
                ->orderByDesc('version_number')
                ->limit(10)
                ->get();

            $errors = (array) ($preview['errors'] ?? []);

            $platforms[$platform] = [
                'label'       => $label,
                'active'      => $config?->activePublication,
                'unpublished' => (bool) $config?->has_unpublished_changes,
                'errors'      => $errors,
                'warnings'    => (array) ($preview['warnings'] ?? []),
                'summary'     => is_array($preview['summary'] ?? null) ? $preview['summary'] : null,
                'identical'   => (bool) ($preview['identical'] ?? false),
                'can_publish' => $errors === [] && ! ($preview['identical'] ?? false),
                'history'     => $history,
                'config_url'  => url("/api/v1/app/{$application->key}/{$platform}/config"),
            ];
        }

        return view('admin.applications.publications.index', compact('application', 'platforms'));
    }

    public function publish(Request $request, Application $application, string $platform): RedirectResponse
    {
        abort_unless(array_key_exists($platform, self::PLATFORMS), 404);

        $data = $request->validate([
            'change_note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $publication = $this->service->publish(
                $application,
                $platform,
                $data['change_note'] ?? null,
                (int) $request->user()->id
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->forgetPointer($application, $platform);

        return back()->with(
            'success',
            "Konfigurasi {$platform} dipublikasikan sebagai v{$publication->version_number}. Aplikasi pengguna memuatnya saat dibuka / kembali aktif."
        );
    }

    public function rollback(Request $request, Application $application, AppConfigPublication $publication): RedirectResponse
    {
        abort_unless((int) $publication->application_id === (int) $application->id, 404);

        $platform = $publication->platform instanceof \BackedEnum ? $publication->platform->value : (string) $publication->platform;

        try {
            $new = $this->service->rollback(
                $application,
                $platform,
                $publication,
                "Rollback ke v{$publication->version_number}",
                (int) $request->user()->id
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->forgetPointer($application, $platform);

        return back()->with('success', "Rollback berhasil: isi v{$publication->version_number} aktif kembali sebagai v{$new->version_number}.");
    }

    private function forgetPointer(Application $application, string $platform): void
    {
        Cache::forget("dp:ptr:{$application->key}:{$platform}");
    }
}