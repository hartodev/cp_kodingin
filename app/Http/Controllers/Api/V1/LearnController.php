<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\DiscussionThread;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Support\CourseProgress;
use App\Support\LearningAccess;
use App\Support\LearningPresenter;
use App\Support\LessonSource;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Belajar: kursus milik pengguna, struktur materi, isi materi, progres, dan sertifikat.
 * Rute {course} memakai slug dan dijaga middleware "enrolled" (pengguna terdaftar atau admin).
 *
 *   GET  /api/v1/learn/my-courses?status=all|in_progress|completed&page=&per_page=
 *   GET  /api/v1/learn/certificates
 *   GET  /api/v1/learn/courses/{course}
 *   GET  /api/v1/learn/courses/{course}/lessons/{lesson}
 *   POST /api/v1/learn/courses/{course}/lessons/{lesson}/progress   {is_completed?, watched_seconds?}
 *   GET  /api/v1/learn/courses/{course}/certificate
 */
class LearnController extends ApiController
{
    public function myCourses(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'status'   => ['nullable', 'in:all,in_progress,completed'],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        $user    = $request->user();
        $status  = $params['status'] ?? 'all';
        $perPage = (int) ($params['per_page'] ?? 12);
        $page    = (int) ($params['page'] ?? 1);

        $enrollments = Enrollment::query()
            ->with(['course' => fn($q) => $q->with(['category:id,name,slug', 'level:id,name,slug'])])
            ->where('user_id', $user->id)
            ->where('have_access', true)
            ->whereHas('course')
            ->orderByDesc('enrolled_at')
            ->orderByDesc('id')
            ->get();

        $items = $enrollments->map(function (Enrollment $enrollment) use ($user) {
            $course   = $enrollment->course;
            $summary  = CourseProgress::summary((int) $user->id, $course);
            $activeIds = CourseProgress::activeLessonIds($course);

            $last = LessonProgress::query()
                ->where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->whereIn('lesson_id', $activeIds)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();

            return [
                'course'       => LearningPresenter::courseInfo($course) + [
                    'category' => $course->category?->name,
                    'level'    => $course->level?->name,
                ],
                'progress'     => $summary,
                'enrolled_at'  => $enrollment->enrolled_at?->toIso8601String(),
                'last_activity_at' => $last?->updated_at?->toIso8601String(),
                'last_lesson'  => $last && $last->lesson ? [
                    'id'    => (int) $last->lesson->id,
                    'title' => $last->lesson->title,
                ] : null,
            ];
        });

        $items = match ($status) {
            'completed'   => $items->filter(fn($i) => $i['progress']['finished']),
            'in_progress' => $items->reject(fn($i) => $i['progress']['finished']),
            default       => $items,
        };

        // Yang terakhir dipelajari di atas.
        $items = $items->sortByDesc(fn($i) => $i['last_activity_at'] ?? $i['enrolled_at'] ?? '')->values();

        $paginator = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page
        );

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->items(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ]);
    }

    public function certificates(Request $request): JsonResponse
    {
        $items = Certificate::query()
            ->with('course:id,title,slug,thumbnail')
            ->where('user_id', $request->user()->id)
            ->latest('issued_at')
            ->get()
            ->map(fn(Certificate $certificate) => LearningPresenter::certificate($certificate) + [
                'course' => $certificate->course ? [
                    'id'            => (int) $certificate->course->id,
                    'title'         => $certificate->course->title,
                    'slug'          => $certificate->course->slug,
                    'thumbnail_url' => MediaUrl::make($certificate->course->thumbnail),
                ] : null,
            ])
            ->values();

        return $this->ok(['items' => $items, 'meta' => ['count' => $items->count()]]);
    }

    public function course(Request $request, string $course): JsonResponse
    {
        $user  = $request->user();
        $model = LearningAccess::course($user, $course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $chapters  = LearningPresenter::activeChapters($model);
        $lessons   = $chapters->flatMap->lessons->values();
        $activeIds = $lessons->pluck('id')->map(fn($id) => (int) $id);

        $progress = LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $activeIds)
            ->get(['lesson_id', 'is_completed', 'watched_seconds'])
            ->keyBy('lesson_id');

        $completed  = $progress->map(fn($p) => (bool) $p->is_completed);
        $lastOpened = LearningPresenter::lastOpenedLessonId((int) $user->id, $model, $activeIds);
        $summary    = CourseProgress::summary((int) $user->id, $model);

        $certificate = Certificate::query()
            ->where('user_id', $user->id)
            ->where('course_id', $model->id)
            ->first();

        return $this->ok([
            'course'           => LearningPresenter::courseInfo($model),
            'progress'         => $summary,
            'resume_lesson_id' => LearningPresenter::resumeLessonId($lessons, $completed, $lastOpened),
            'last_lesson_id'   => $lastOpened,
            'chapters'         => $chapters->map(fn($chapter) => [
                'id'      => (int) $chapter->id,
                'title'   => $chapter->title,
                'lessons' => $chapter->lessons->map(fn($lesson) => [
                    'id'              => (int) $lesson->id,
                    'title'           => $lesson->title,
                    'file_type'       => $lesson->file_type,
                    'storage'         => $lesson->storage,
                    'duration'        => $lesson->duration,
                    'is_completed'    => (bool) ($completed[$lesson->id] ?? false),
                    'is_opened'       => $progress->has($lesson->id),
                    'watched_seconds' => (int) ($progress->get($lesson->id)?->watched_seconds ?? 0),
                ])->values(),
            ])->values(),
            'certificate'      => [
                'enabled'   => (bool) $model->certificate,
                'available' => (bool) $model->certificate && $summary['finished'],
                'issued'    => LearningPresenter::certificate($certificate),
            ],
            'discussions_count' => DiscussionThread::query()->where('course_id', $model->id)->count(),
        ]);
    }

    public function lesson(Request $request, string $course, int $lesson): JsonResponse
    {
        $user  = $request->user();
        $model = LearningAccess::course($user, $course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $chapters = LearningPresenter::activeChapters($model);
        $lessons  = $chapters->flatMap->lessons->values();
        $index    = $lessons->search(fn($l) => (int) $l->id === $lesson);

        if ($index === false) {
            return $this->fail('Materi tidak ditemukan atau sudah tidak aktif.', 404);
        }

        /** @var CourseLesson $current */
        $current = $lessons[$index];
        $chapter = $chapters->first(fn($c) => (int) $c->id === (int) $current->chapter_id);

        // Tandai dibuka: dipakai untuk "lanjutkan belajar".
        $record = LessonProgress::firstOrCreate([
            'user_id'   => $user->id,
            'course_id' => $model->id,
            'lesson_id' => $current->id,
        ]);
        $record->touch();

        $neighbor = fn($l) => $l ? ['id' => (int) $l->id, 'title' => $l->title] : null;

        return $this->ok([
            'course'   => LearningPresenter::courseInfo($model),
            'chapter'  => $chapter ? ['id' => (int) $chapter->id, 'title' => $chapter->title] : null,
            'lesson'   => [
                'id'              => (int) $current->id,
                'title'           => $current->title,
                'description'     => $current->description,
                'file_type'       => $current->file_type,
                'storage'         => $current->storage,
                'duration'        => $current->duration,
                'volume'          => $current->volume,
                'downloadable'    => (bool) $current->downloadable,
                'source'          => LessonSource::make($current->storage, $current->file_path),
                'is_completed'    => (bool) $record->is_completed,
                'watched_seconds' => (int) $record->watched_seconds,
                'position'        => $index + 1,
                'total'           => $lessons->count(),
            ],
            'prev'     => $neighbor($index > 0 ? $lessons[$index - 1] : null),
            'next'     => $neighbor($index < $lessons->count() - 1 ? $lessons[$index + 1] : null),
            'progress' => CourseProgress::summary((int) $user->id, $model),
            'discussions_count' => DiscussionThread::query()
                ->where('course_id', $model->id)
                ->where('lesson_id', $current->id)
                ->count(),
        ]);
    }

    public function progress(Request $request, string $course, int $lesson): JsonResponse
    {
        $data = $request->validate([
            'is_completed'    => ['nullable', 'boolean'],
            'watched_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $user  = $request->user();
        $model = LearningAccess::course($user, $course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $lessonModel = CourseLesson::query()->where('id', $lesson)->where('course_id', $model->id)->first();

        if ($lessonModel === null || ! CourseProgress::isActiveLesson($model, $lessonModel)) {
            return $this->fail('Materi tidak ditemukan atau sudah tidak aktif.', 404);
        }

        $record = LessonProgress::firstOrCreate([
            'user_id'   => $user->id,
            'course_id' => $model->id,
            'lesson_id' => $lessonModel->id,
        ]);

        $changes = [];

        if (array_key_exists('is_completed', $data) && $data['is_completed'] !== null) {
            $changes['is_completed'] = (bool) $data['is_completed'];
        }

        if (array_key_exists('watched_seconds', $data) && $data['watched_seconds'] !== null) {
            $changes['watched_seconds'] = (int) $data['watched_seconds'];
        }

        if ($changes === []) {
            $record->touch();
        } else {
            $record->update($changes);
        }

        $summary = CourseProgress::summary((int) $user->id, $model);

        return $this->ok([
            'lesson'                => [
                'id'              => (int) $lessonModel->id,
                'is_completed'    => (bool) $record->is_completed,
                'watched_seconds' => (int) $record->watched_seconds,
            ],
            'progress'              => $summary,
            'certificate_available' => (bool) $model->certificate && $summary['finished'],
        ], ($changes['is_completed'] ?? false) ? 'Materi ditandai selesai.' : 'Progres disimpan.');
    }

    public function certificate(Request $request, string $course): JsonResponse
    {
        $user  = $request->user();
        $model = LearningAccess::course($user, $course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        if (! $model->certificate) {
            return $this->fail('Kursus ini tidak menyediakan sertifikat.', 422);
        }

        $summary = CourseProgress::summary((int) $user->id, $model);

        if (! $summary['finished']) {
            return $this->fail(
                'Selesaikan semua materi terlebih dahulu (' . $summary['completed'] . '/' . $summary['total'] . ' selesai).',
                422,
                ['progress' => $summary]
            );
        }

        $certificate = Certificate::issueFor((int) $user->id, (int) $model->id);

        return $this->ok(LearningPresenter::certificate($certificate) + [
            'course'    => LearningPresenter::courseInfo($model),
            'user_name' => $user->name,
        ], 'Sertifikat tersedia.');
    }
}