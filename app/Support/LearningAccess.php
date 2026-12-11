<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;

/**
 * Siapa yang boleh membuka materi kursus: admin, atau pengguna dengan enrollment have_access.
 */
final class LearningAccess
{
    public static function canAccess(?User $user, Course|int $course): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        $courseId = $course instanceof Course ? (int) $course->id : $course;

        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('have_access', true)
            ->exists();
    }

    /** Kursus (termasuk yang sudah nonaktif) berdasarkan slug, bila pengguna boleh membukanya. */
    public static function course(?User $user, string $slug): ?Course
    {
        $course = Course::query()->where('slug', $slug)->first();

        return $course !== null && self::canAccess($user, $course) ? $course : null;
    }
}