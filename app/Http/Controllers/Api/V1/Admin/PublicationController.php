<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\PublicationActionRequest;
use App\Http\Resources\Api\PublicationResource;
use App\Models\AppConfigPublication;
use App\Models\Application;
use App\Services\PublicationBuilder;
use App\Services\PublicationService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class PublicationController extends ApiController
{
    private const PLATFORMS = ['mobile', 'web'];

    public function __construct(private readonly PublicationService $service) {}

    public function index(Application $application): JsonResponse
    {
        $out = [];

        foreach (self::PLATFORMS as $platform) {
            $config = $application->platformConfigs()
                ->where('platform', $platform)
                ->with('activePublication.publisher')
                ->first();

            // Kolom snapshot sengaja tidak dimuat agar riwayat tetap ringan.
            $history = $application->publications()
                ->where('platform', $platform)
                ->select(['id', 'application_id', 'platform', 'version_number', 'action', 'source_publication_id', 'schema_version', 'snapshot_hash', 'published_by', 'published_at', 'change_note', 'created_at'])
                ->with(['publisher', 'sourcePublication:id,version_number'])
                ->orderByDesc('version_number')
                ->limit(50)
                ->get();

            $active = $config?->activePublication;

            $out[$platform] = [
                'active'                  => $active ? $this->present($active) : null,
                'has_unpublished_changes' => (bool) $config?->has_unpublished_changes,
                'history'                 => PublicationResource::collection($history)->resolve(),
                'endpoints'               => $this->endpoints($application, $platform),
            ];
        }

        return $this->ok($out);
    }

    /** Membangun dan memvalidasi konfigurasi tanpa menyimpan apa pun. Tambahkan ?include_snapshot=1 untuk isi lengkapnya. */
    public function preview(Request $request, Application $application, string $platform): JsonResponse
    {
        $this->ensurePlatform($platform);

        $result = $this->service->preview($application, $platform);
        $active = $result['active'];

        $payload = [
            'platform'     => $platform,
            'problems'     => $result['errors'],
            'warnings'     => $result['warnings'],
            'identical'    => $result['identical'],
            'can_publish'  => $result['errors'] === [] && ! $result['identical'],
            'next_version' => $result['next_version'],
            'new_hash'     => $result['hash'],
            'summary'      => $result['summary'],
            'active'       => $active ? [
                'id'             => $active->id,
                'version_number' => $active->version_number,
                'snapshot_hash'  => $active->snapshot_hash,
            ] : null,
        ];

        if ($request->boolean('include_snapshot')) {
            $payload['snapshot'] = $result['snapshot'];
        }

        return $this->ok($payload);
    }

    public function publish(PublicationActionRequest $request, Application $application, string $platform): JsonResponse
    {
        $this->ensurePlatform($platform);

        try {
            $publication = $this->service->publish($application, $platform, $request->validated('change_note'), $this->userId($request));
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->created($this->present($publication), "Konfigurasi {$platform} dipublikasikan sebagai v{$publication->version_number}.");
    }

    public function show(Application $application, AppConfigPublication $publication): JsonResponse
    {
        $publication->load(['publisher', 'sourcePublication']);

        $snapshot = is_array($publication->snapshot) ? $publication->snapshot : [];

        return $this->ok($this->present($publication) + [
            'summary'  => PublicationBuilder::summarize($snapshot),
            'snapshot' => $snapshot,
        ]);
    }

    /** Membuat publikasi baru berisi salinan snapshot lama. Riwayat tidak diubah. */
    public function rollback(PublicationActionRequest $request, Application $application, AppConfigPublication $publication): JsonResponse
    {
        try {
            $new = $this->service->rollback(
                $application,
                $publication->platform->value,
                $publication,
                $request->validated('change_note'),
                $this->userId($request)
            );
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->created(
            $this->present($new),
            "Rollback berhasil: v{$publication->version_number} dipublikasikan ulang sebagai v{$new->version_number}."
        );
    }

    // ─────────────────────────── pembantu ───────────────────────────

    private function ensurePlatform(string $platform): void
    {
        abort_unless(in_array($platform, self::PLATFORMS, true), 404);
    }

    private function present(AppConfigPublication $publication): array
    {
        return (new PublicationResource($publication))->resolve();
    }

    /** URL Public API yang dibaca Flutter dan Web (kosong jika rute publik belum dipasang). */
    private function endpoints(Application $application, string $platform): array
    {
        if (! Route::has('api.v1.app.version')) {
            return [];
        }

        $params = ['appKey' => $application->key, 'platform' => $platform];

        return [
            'version'    => route('api.v1.app.version', $params),
            'config'     => route('api.v1.app.config', $params),
            'branding'   => route('api.v1.app.branding', $params),
            'theme'      => route('api.v1.app.theme', $params),
            'navigation' => route('api.v1.app.navigation', $params),
        ];
    }
}
