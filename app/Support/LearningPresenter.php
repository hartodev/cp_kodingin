<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\DiscussionReply;
use App\Models\DiscussionThread;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Bentuk data API belajar (kursus, progres, materi, diskusi, sertifikat).
 */
final class LearningPresenter
{
    /** @return array<string,mixed> */
    public static function courseInfo(Course $course): array
    {
        return [
            'id'            => (int) $course->id,
            'title'         => $course->title,
            'slug'          => $course->slug,
            'thumbnail_url' => MediaUrl::make($course->thumbnail),
            'duration'      => $course->duration,
            'certificate'   => (bool) $course->certificate,
            'qna'           => (bool) $course->qna,
            'is_active'     => $course->status === 'active',
        ];
    }

    /**
     * Materi aktif terurut (bab aktif, lalu urutan materi), dikelompokkan per bab.
     *
     * @return Collection<int, \App\Models\CourseChapter>
     */
    public static function activeChapters(Course $course): Collection
    {
        return $course->chapters()
            ->where('status', true)
            ->with(['lessons' => fn($q) => $q->where('status', true)])
            ->get()
            ->filter(fn($chapter) => $chapter->lessons->isNotEmpty())
            ->values();
    }

    /**
     * Materi yang disarankan untuk dilanjutkan:
     *  1. materi terakhir dibuka bila belum selesai
     *  2. materi belum selesai pertama setelah materi terakhir dibuka
     *  3. materi belum selesai pertama
     *  4. materi terakhir dibuka / materi pertama
     *
     * @param Collection<int, \App\Models\CourseLesson> $lessons  urut
     * @param Collection<int|string, bool> $completed  lesson_id => is_completed
     */
    public static function resumeLessonId(Collection $lessons, Collection $completed, ?int $lastOpenedId): ?int
    {
        if ($lessons->isEmpty()) {
            return null;
        }

        $done = fn($lesson) => (bool) ($completed[$lesson->id] ?? false);
        $index = $lastOpenedId === null ? false : $lessons->search(fn($l) => (int) $l->id === $lastOpenedId);

        if ($index !== false) {
            $last = $lessons[$index];
            if (! $done($last)) {
                return (int) $last->id;
            }

            $after = $lessons->slice($index + 1)->first(fn($l) => ! $done($l));
            if ($after !== null) {
                return (int) $after->id;
            }
        }

        $firstOpen = $lessons->first(fn($l) => ! $done($l));

        return (int) ($firstOpen ?? ($index !== false ? $lessons[$index] : $lessons->first()))->id;
    }

    /** Materi terakhir dibuka pengguna di kursus ini (hanya materi aktif). */
    public static function lastOpenedLessonId(int $userId, Course $course, Collection $activeIds): ?int
    {
        if ($activeIds->isEmpty()) {
            return null;
        }

        $id = LessonProgress::query()
            ->where('user_id', $userId)
            ->where('course_id', $course->id)
            ->whereIn('lesson_id', $activeIds)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->value('lesson_id');

        return $id === null ? null : (int) $id;
    }

    /** @return array<string,mixed>|null */
    public static function certificate(?Certificate $certificate): ?array
    {
        if ($certificate === null) {
            return null;
        }

        return [
            'id'                 => (int) $certificate->id,
            'certificate_number' => $certificate->certificate_number,
            'issued_at'          => $certificate->issued_at?->toIso8601String(),
            // URL unduhan PDF bertanda tangan, berlaku 30 menit (lihat CertificatePdf).
            'file_url'           => CertificatePdf::signedUrl($certificate),
        ];
    }

    /** @return array<string,mixed> */
    public static function user(?User $user): array
    {
        return [
            'id'           => (int) ($user?->id ?? 0),
            'name'         => $user?->name ?? 'Pengguna',
            'image_url'    => MediaUrl::make($user?->image),
            'is_admin'     => $user?->role === 'admin',
        ];
    }

    /** @return array<string,mixed> */
    public static function thread(DiscussionThread $thread, ?User $viewer): array
    {
        return [
            'id'            => (int) $thread->id,
            'title'         => $thread->title,
            'body'          => $thread->body,
            'is_solved'     => (bool) $thread->is_solved,
            'lesson'        => $thread->lesson ? ['id' => (int) $thread->lesson->id, 'title' => $thread->lesson->title] : null,
            'user'          => self::user($thread->user),
            'replies_count' => (int) ($thread->replies_count ?? $thread->replies()->count()),
            'is_mine'       => $viewer !== null && (int) $thread->user_id === (int) $viewer->id,
            'can_delete'    => self::canModerate($thread->user_id, $viewer),
            'created_at'    => $thread->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string,mixed> */
    public static function reply(DiscussionReply $reply, ?User $viewer): array
    {
        return [
            'id'         => (int) $reply->id,
            'body'       => $reply->body,
            'is_answer'  => (bool) $reply->is_answer,
            'user'       => self::user($reply->user),
            'is_mine'    => $viewer !== null && (int) $reply->user_id === (int) $viewer->id,
            'can_delete' => self::canModerate($reply->user_id, $viewer),
            'created_at' => $reply->created_at?->toIso8601String(),
        ];
    }

    /** Pemilik atau admin. */
    public static function canModerate(int|string|null $ownerId, ?User $viewer): bool
    {
        return $viewer !== null && ($viewer->role === 'admin' || (int) $ownerId === (int) $viewer->id);
    }
}