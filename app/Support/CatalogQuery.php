<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;

/**
 * Query kursus untuk katalog publik: hanya status "active", lengkap dengan
 * jumlah siswa, jumlah materi aktif, jumlah ulasan, dan rata-rata rating.
 */
final class CatalogQuery
{
    public static function courses(): Builder
    {
        return Course::query()
            ->where('courses.status', 'active')
            ->with([
                'category:id,name,slug',
                'level:id,name,slug',
            ])
            ->withCount([
                'enrollments as students_count' => fn($q) => $q->where('have_access', true),
                'reviews as reviews_count',
                'lessons as lessons_count' => fn($q) => $q
                    ->where('course_lessons.status', true)
                    ->where('course_chapters.status', true),
            ])
            ->withAvg('reviews as rating_avg', 'rating');
    }

    /** Karakter % dan _ dari pengguna dianggap huruf biasa, bukan pola LIKE. */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}