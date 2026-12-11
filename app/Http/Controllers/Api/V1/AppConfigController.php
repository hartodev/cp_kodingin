<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PublicConfigService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public API konfigurasi aplikasi. Hanya membaca publikasi aktif (beku), tanpa login.
 * Format respons mengikuti standar Flutter: {status, message, data}.
 */
class AppConfigController extends Controller
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __construct(private readonly PublicConfigService $service) {}

    /** Pemeriksaan versi ringan: tidak memuat isi konfigurasi. */
    public function version(Request $request, string $appKey, string $platform): Response
    {
        $pointer = $this->service->pointer($appKey, $platform);

        if ($pointer === null) {
            return $this->notFound();
        }

        $etag = $this->service->etag($pointer, 'version');

        if ($this->matches($request->header('If-None-Match'), $etag)) {
            return $this->notModified($etag);
        }

        return $this->ok([
            'version'        => $pointer['version'],
            'hash'           => $pointer['hash'],
            'schema_version' => $pointer['schema_version'],
            'published_at'   => $pointer['published_at'],
        ], $etag);
    }

    public function config(Request $request, string $appKey, string $platform): Response
    {
        return $this->resource($request, $appKey, $platform, 'config', fn(array $d) => $d);
    }

    public function branding(Request $request, string $appKey, string $platform): Response
    {
        return $this->resource($request, $appKey, $platform, 'branding', fn(array $d) => [
            'meta'     => $d['meta'],
            'app_icon' => $d['app_icon'],
            'branding' => $d['branding'],
            'assets'   => $d['assets'],
        ]);
    }

    public function theme(Request $request, string $appKey, string $platform): Response
    {
        return $this->resource($request, $appKey, $platform, 'theme', fn(array $d) => [
            'meta'  => $d['meta'],
            'theme' => $d['theme'],
        ]);
    }

    public function navigation(Request $request, string $appKey, string $platform): Response
    {
        return $this->resource($request, $appKey, $platform, 'navigation', fn(array $d) => [
            'meta'       => $d['meta'],
            'navigation' => $d['navigation'],
        ]);
    }

    public function layout(Request $request, string $appKey, string $platform, string $page): Response
    {
        return $this->resource($request, $appKey, $platform, 'layout:' . $page, function (array $d) use ($page) {
            foreach ($d['pages'] as $item) {
                if ((string) $item['key'] === $page) {
                    return ['meta' => $d['meta'], 'page' => $item];
                }
            }

            return null;
        });
    }

    // ─────────────────────────── pembantu ───────────────────────────

    /**
     * @param callable(array): (array|null) $slice potongan data yang dikirim; null = tidak ditemukan
     */
    private function resource(Request $request, string $appKey, string $platform, string $scope, callable $slice): Response
    {
        $pointer = $this->service->pointer($appKey, $platform);

        if ($pointer === null) {
            return $this->notFound();
        }

        $blocked = $this->incompatible($request, $pointer);

        if ($blocked !== null) {
            return $blocked;
        }

        // Cek 304 sebelum memuat isi konfigurasi.
        $etag = $this->service->etag($pointer, $scope);

        if ($this->matches($request->header('If-None-Match'), $etag)) {
            return $this->notModified($etag);
        }

        $bundle = $this->service->bundle($pointer);

        if ($bundle === null) {
            return $this->notFound();
        }

        $part = $slice($bundle);

        if ($part === null) {
            return $this->error('Halaman tidak ditemukan pada konfigurasi aktif.', 404);
        }

        return $this->ok($part, $etag);
    }

    /** Klien yang memberi tahu versi skema yang didukungnya, dan versinya lebih lama dari konfigurasi. */
    private function incompatible(Request $request, array $pointer): ?Response
    {
        $client = $request->header('X-Config-Schema');

        if ($client === null || ! ctype_digit($client)) {
            return null;
        }

        if ((int) $client < $pointer['schema_version']) {
            return $this->error('Versi aplikasi Anda tidak mendukung konfigurasi terbaru. Silakan perbarui aplikasi.', 426);
        }

        return null;
    }

    private function matches(?string $header, string $etag): bool
    {
        if ($header === null || trim($header) === '') {
            return false;
        }

        if (trim($header) === '*') {
            return true;
        }

        $current = $this->normalize($etag);

        foreach (explode(',', $header) as $candidate) {
            if ($this->normalize($candidate) === $current) {
                return true;
            }
        }

        return false;
    }

    /** Abaikan awalan W/ (server web boleh melemahkan ETag saat kompresi) dan tanda kutip. */
    private function normalize(string $etag): string
    {
        $etag = trim($etag);

        if (str_starts_with($etag, 'W/')) {
            $etag = substr($etag, 2);
        }

        return trim($etag, '" ');
    }

    private function headers(string $etag): array
    {
        return [
            'ETag'          => $etag,
            'Cache-Control' => 'public, no-cache',
            'Vary'          => 'Accept-Encoding',
        ];
    }

    private function ok(array $data, string $etag): Response
    {
        return response()->json(
            ['status' => true, 'message' => 'OK', 'data' => $data],
            200,
            $this->headers($etag),
            self::JSON_FLAGS
        );
    }

    private function notModified(string $etag): Response
    {
        return response('', 304, $this->headers($etag));
    }

    private function notFound(): Response
    {
        // Pesan sama untuk "aplikasi tidak ada", "tidak aktif", dan "belum dipublikasikan".
        return $this->error('Konfigurasi belum tersedia untuk aplikasi dan platform ini.', 404);
    }

    private function error(string $message, int $code): Response
    {
        return response()->json(
            ['status' => false, 'message' => $message, 'data' => null],
            $code,
            ['Cache-Control' => 'no-store'],
            self::JSON_FLAGS
        );
    }
}
