<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseChapter;
use App\Models\CourseLesson;
use App\Models\LessonProgress;
use Illuminate\Support\Collection;

/**
 * Hitung progress belajar HANYA dari lesson aktif di chapter aktif.
 * Sebelumnya progress lesson yang sudah dinonaktifkan/dipindah ikut dihitung,
 * sehingga persentase bisa lebih dari 100%.
 */
final class CourseProgress
{
    /** @return Collection<int,int> */
    public static function activeLessonIds(Course|int $course): Collection
    {
        $courseId = $course instanceof Course ? (int) $course->id : $course;

        return CourseLesson::query()
            ->where('course_id', $courseId)
            ->where('status', true)
            ->whereIn(
                'chapter_id',
                CourseChapter::query()->select('id')->where('course_id', $courseId)->where('status', true)
            )
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values();
    }

    public static function isActiveLesson(Course|int $course, CourseLesson $lesson): bool
    {
        return self::activeLessonIds($course)->contains((int) $lesson->id);
    }

    /**
     * @return array{total:int, completed:int, percentage:int, finished:bool}
     */
    public static function summary(int $userId, Course|int $course): array
    {
        $ids   = self::activeLessonIds($course);
        $total = $ids->count();

        $completed = $total === 0 ? 0 : LessonProgress::query()
            ->where('user_id', $userId)
            ->whereIn('lesson_id', $ids)
            ->where('is_completed', true)
            ->count();

        $completed  = min($completed, $total);
        $percentage = $total > 0 ? (int) min(100, round($completed / $total * 100)) : 0;

        return [
            'total'      => $total,
            'completed'  => $completed,
            'percentage' => $percentage,
            'finished'   => $total > 0 && $completed >= $total,
        ];
    }
}