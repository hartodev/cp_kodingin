<?php

namespace App\Http\Controllers\User;

// php artisan make:controller User/LearnController

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\DiscussionThread;
use App\Models\LessonProgress;
use App\Support\CourseProgress;
use Illuminate\Http\Request;

class LearnController extends Controller
{
    // GET /dashboard/learn/{course}
    // Redirect ke lesson pertama yang belum selesai
    public function index(Course $course)
    {
        $this->loadActiveLessons($course);

        $allLessons = $course->chapters->flatMap->lessons;

        $progress = LessonProgress::where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->whereIn('lesson_id', $allLessons->pluck('id'))
            ->pluck('is_completed', 'lesson_id');

        $firstLesson = $allLessons->first(fn($l) => ! ($progress[$l->id] ?? false))
            ?? $allLessons->first();

        if ($firstLesson) {
            return redirect()->route('user.learn.show', [$course, $firstLesson]);
        }

        // Kalau tidak ada lesson sama sekali
        return view('user.learn.index', compact('course', 'progress'));
    }

    // GET /dashboard/learn/{course}/{lesson}
    public function show(Course $course, CourseLesson $lesson)
    {
        // Lesson harus milik kursus ini
        if ((int) $lesson->course_id !== (int) $course->id) {
            abort(404);
        }

        $this->loadActiveLessons($course);

        $allLessons = $course->chapters->flatMap->lessons->values();

        // Lesson nonaktif / di chapter nonaktif tidak bisa dibuka (kecuali admin untuk pratinjau)
        if (auth()->user()->role !== 'admin' && ! $allLessons->contains('id', $lesson->id)) {
            abort(404);
        }

        // Tandai lesson ini sudah dibuka (buat record progress jika belum ada)
        LessonProgress::firstOrCreate([
            'user_id'   => auth()->id(),
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
        ]);

        // Progress hanya untuk lesson aktif
        $progress = LessonProgress::where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->whereIn('lesson_id', $allLessons->pluck('id'))
            ->pluck('is_completed', 'lesson_id');

        // Navigasi prev/next lesson
        $currentIdx = $allLessons->search(fn($l) => $l->id === $lesson->id);
        $prevLesson = $currentIdx !== false && $currentIdx > 0 ? $allLessons[$currentIdx - 1] : null;
        $nextLesson = $currentIdx !== false && $currentIdx < $allLessons->count() - 1 ? $allLessons[$currentIdx + 1] : null;

        // Cek apakah sudah bisa dapat sertifikat
        $totalLessons     = $allLessons->count();
        $completedLessons = min(collect($progress)->filter()->count(), $totalLessons);
        $canGetCert       = $totalLessons > 0 && $completedLessons >= $totalLessons;

        // Diskusi lesson ini
        $discussions = DiscussionThread::with(['user', 'replies.user'])
            ->where('course_id', $course->id)
            ->where('lesson_id', $lesson->id)
            ->withCount('replies')
            ->latest()
            ->limit(10)
            ->get();

        return view('user.learn.show', compact(
            'course',
            'lesson',
            'progress',
            'prevLesson',
            'nextLesson',
            'canGetCert',
            'discussions'
        ));
    }

    // POST /dashboard/learn/{course}/{lesson}/progress
    public function updateProgress(Request $request, Course $course, CourseLesson $lesson)
    {
        $request->validate([
            'is_completed'    => 'boolean',
            'watched_seconds' => 'nullable|integer|min:0',
        ]);

        if ((int) $lesson->course_id !== (int) $course->id || ! CourseProgress::isActiveLesson($course, $lesson)) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Materi tidak ditemukan di kursus ini.',
            ], 404);
        }

        $lessonProgress = LessonProgress::firstOrCreate([
            'user_id'   => auth()->id(),
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
        ]);

        $lessonProgress->update([
            'is_completed'    => $request->boolean('is_completed', false),
            'watched_seconds' => $request->watched_seconds ?? $lessonProgress->watched_seconds,
        ]);

        $summary = CourseProgress::summary((int) auth()->id(), $course);

        // "success" tetap dikirim untuk JavaScript halaman web yang sudah ada.
        return response()->json([
            'status'     => true,
            'success'    => true,
            'percentage' => $summary['percentage'],
            'completed'  => $summary['completed'],
            'total'      => $summary['total'],
        ]);
    }

    /** Muat chapter aktif dan lesson aktif, terurut. */
    private function loadActiveLessons(Course $course): void
    {
        $course->load([
            'chapters' => fn($q) => $q->where('status', true)->orderBy('order'),
            'chapters.lessons' => fn($q) => $q->where('status', true)->orderBy('order'),
        ]);
    }
}