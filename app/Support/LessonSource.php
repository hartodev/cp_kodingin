<?php

namespace App\Support;

/**
 * Sumber video/berkas materi menjadi bentuk yang siap diputar aplikasi.
 *
 *   storage: upload | youtube | vimeo | external_link
 *   url    : URL lengkap (upload diubah lewat MediaUrl)
 *   youtube_id / vimeo_id : diisi bila bisa dikenali dari link
 */
final class LessonSource
{
    /** @return array{storage:string, url:?string, youtube_id:?string, vimeo_id:?string}|null */
    public static function make(?string $storage, ?string $path): ?array
    {
        $path = $path === null ? '' : trim($path);

        if ($path === '' || $storage === null || $storage === '') {
            return null;
        }

        $youtubeId = $storage === 'youtube' ? self::youtubeId($path) : null;
        $vimeoId   = $storage === 'vimeo' ? self::vimeoId($path) : null;

        $url = match ($storage) {
            'upload'  => MediaUrl::make($path),
            'youtube' => $youtubeId !== null ? 'https://www.youtube.com/watch?v=' . $youtubeId : $path,
            'vimeo'   => $vimeoId !== null ? 'https://vimeo.com/' . $vimeoId : $path,
            default   => $path,
        };

        return [
            'storage'    => $storage,
            'url'        => $url,
            'youtube_id' => $youtubeId,
            'vimeo_id'   => $vimeoId,
        ];
    }

    /** Link YouTube apa pun (watch, youtu.be, embed, shorts, live) atau ID 11 karakter. */
    public static function youtubeId(string $value): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value) === 1) {
            return $value;
        }

        $patterns = [
            '#youtu\.be/([A-Za-z0-9_-]{11})#',
            '#[?&]v=([A-Za-z0-9_-]{11})#',
            '#/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})#',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value, $match) === 1) {
                return $match[1];
            }
        }

        return null;
    }

    public static function vimeoId(string $value): ?string
    {
        if (preg_match('/^\d{6,12}$/', $value) === 1) {
            return $value;
        }

        return preg_match('#vimeo\.com/(?:video/)?(\d{6,12})#', $value, $match) === 1 ? $match[1] : null;
    }
}