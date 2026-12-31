<?php

namespace App\Support;

/**
 * Teks halaman legal dari Pengaturan menjadi HTML aman (W3.1).
 * Format sederhana, tanpa HTML:
 *   # Judul bagian        -> <h2>
 *   ## Sub judul          -> <h3>
 *   - butir               -> <ul><li>
 *   baris kosong          -> paragraf baru
 * Semua teks di-escape, jadi admin tidak bisa menyisipkan script.
 */
final class LegalText
{
    public static function toHtml(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        $html = [];

        foreach (preg_split("/\n\s*\n/", $text) ?: [] as $block) {
            $lines = array_values(array_filter(array_map('rtrim', explode("\n", $block)), fn ($l) => $l !== ''));
            if ($lines === []) {
                continue;
            }

            if (str_starts_with($lines[0], '## ')) {
                $html[] = '<h3>' . e(substr(array_shift($lines), 3)) . '</h3>';
            } elseif (str_starts_with($lines[0], '# ')) {
                $html[] = '<h2>' . e(substr(array_shift($lines), 2)) . '</h2>';
            }
            if ($lines === []) {
                continue;
            }

            $isList = array_reduce($lines, fn ($ok, $l) => $ok && str_starts_with(ltrim($l), '- '), true);
            if ($isList) {
                $items = array_map(fn ($l) => '<li>' . e(substr(ltrim($l), 2)) . '</li>', $lines);
                $html[] = '<ul>' . implode('', $items) . '</ul>';
            } else {
                $html[] = '<p>' . implode('<br>', array_map(fn ($l) => e($l), $lines)) . '</p>';
            }
        }

        return implode("\n", $html);
    }
}