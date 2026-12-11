<?php

namespace App\Support;

/**
 * Path gambar/berkas dari database menjadi URL lengkap.
 *
 *   https://...              -> apa adanya
 *   storage/blogs/a.jpg      -> asset('storage/blogs/a.jpg')
 *   images/logo.png          -> asset('images/logo.png')   (berkas ada di folder public/)
 *   blogs/a.jpg              -> asset('storage/blogs/a.jpg') (hasil ->store('blogs', 'public'))
 *
 * Admin menyimpan unggahan lewat Storage disk "public", jadi path tanpa awalan "storage/"
 * diarahkan ke /storage (butuh "php artisan storage:link"). Berkas yang memang ada di
 * folder public/ (gambar bawaan / seeder) tetap dipakai langsung.
 */
final class MediaUrl
{
    public static function make(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim($path);

        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/') || is_file(public_path($path))) {
            return asset($path);
        }

        return asset('storage/' . $path);
    }
}