<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\PublicationBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pratinjau HP (W9.3): menampilkan konfigurasi mobile sebuah aplikasi di bingkai ponsel,
 * digambar dari snapshot yang SAMA dengan yang dibaca Flutter.
 *
 *   source=published : publikasi aktif (persis yang dilihat pengguna aplikasi sekarang)
 *   source=frozen    : versi beku terbaru yang belum dipublikasikan (hasil "Bekukan")
 *
 * Tidak mengubah apa pun. Izin aplikasi.kelola.
 */
class MobilePreviewController extends Controller
{
    public function index(Request $request, PublicationBuilder $builder)
    {
        $apps = Application::orderBy('name')->get(['id', 'key', 'name', 'status']);
        $app = $apps->firstWhere('key', (string) $request->query('app'))
            ?? $apps->firstWhere('key', 'rinova-demo')
            ?? $apps->first();
        $source = $request->query('source') === 'frozen' ? 'frozen' : 'published';

        $snapshot = null;
        $errors = [];
        $warnings = [];
        $meta = null;

        if ($app !== null) {
            $app = Application::find($app->id);

            if ($source === 'frozen') {
                $build = $builder->build($app, 'mobile');
                $snapshot = $build['snapshot'];
                $errors = $build['errors'];
                $warnings = $build['warnings'];
            } else {
                $publication = $app->platformConfigs()->where('platform', 'mobile')->first()?->activePublication;

                if ($publication !== null) {
                    $snapshot = $publication->snapshot;
                    $meta = ['version' => $publication->version_number, 'published_at' => $publication->published_at, 'note' => $publication->change_note];
                } else {
                    $errors[] = ['section' => 'Publikasi', 'message' => 'Aplikasi ini belum pernah dipublikasikan untuk mobile. Pilih "Versi beku terbaru" atau publikasikan dulu.'];
                }
            }
        }

        $assetUrls = [];
        foreach ($snapshot['assets'] ?? [] as $asset) {
            $assetUrls[$asset['id']] = rescue(fn () => Storage::disk($asset['disk'])->url($asset['path']), null, false);
        }

        return view('admin.mobile-preview.index', [
            'apps' => $apps,
            'app' => $app,
            'source' => $source,
            'snapshot' => $snapshot,
            'assetUrls' => $assetUrls,
            'errors_' => $errors,
            'warnings' => $warnings,
            'meta' => $meta,
            'viewer' => ['name' => $request->user()->name, 'email' => $request->user()->email],
        ]);
    }
}