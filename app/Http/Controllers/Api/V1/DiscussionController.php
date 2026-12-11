<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\CourseLesson;
use App\Models\DiscussionReply;
use App\Models\DiscussionThread;
use App\Models\Notification;
use App\Support\LearningAccess;
use App\Support\LearningPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Diskusi (tanya jawab) kursus. Hanya pengguna terdaftar di kursus (atau admin),
 * dan hanya bila fitur Q&A kursus diaktifkan admin.
 *
 *   GET    /api/v1/learn/courses/{course}/discussions?lesson_id=&solved=&mine=&page=
 *   POST   /api/v1/learn/courses/{course}/discussions        {title, body, lesson_id?}
 *   GET    /api/v1/learn/discussions/{thread}
 *   DELETE /api/v1/learn/discussions/{thread}
 *   POST   /api/v1/learn/discussions/{thread}/replies         {body}
 *   POST   /api/v1/learn/discussion-replies/{reply}/answer
 *   DELETE /api/v1/learn/discussion-replies/{reply}
 */
class DiscussionController extends ApiController
{
    public function index(Request $request, string $course): JsonResponse
    {
        $params = validator($request->query(), [
            'lesson_id' => ['nullable', 'integer', 'min:1'],
            'solved'    => ['nullable', 'in:0,1'],
            'mine'      => ['nullable', 'in:0,1'],
            'page'      => ['nullable', 'integer', 'min:1'],
            'per_page'  => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        $user  = $request->user();
        $model = LearningAccess::course($user, $course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $paginator = DiscussionThread::query()
            ->with(['user:id,name,image,role', 'lesson:id,title'])
            ->withCount('replies')
            ->where('course_id', $model->id)
            ->when($params['lesson_id'] ?? null, fn($q, $lessonId) => $q->where('lesson_id', $lessonId))
            ->when(isset($params['solved']), fn($q) => $q->where('is_solved', $params['solved'] === '1'))
            ->when(($params['mine'] ?? '0') === '1', fn($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate((int) ($params['per_page'] ?? 15))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => collect($paginator->items())->map(fn($t) => LearningPresenter::thread($t, $user))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'qna_enabled'  => (bool) $model->qna,
        ]);
    }

    public function store(Request $request, string $course): JsonResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'min:5', 'max:255'],
            'body'      => ['required', 'string', 'min:10', 'max:2000'],
            'lesson_id' => ['nullable', 'integer'],
        ], [
            'title.required' => 'Judul pertanyaan wajib diisi.',
            'title.min'      => 'Judul minimal 5 karakter.',
            'body.required'  => 'Isi pertanyaan wajib diisi.',
            'body.min'       => 'Pertanyaan minimal 10 karakter.',
            'body.max'       => 'Pertanyaan maksimal 2000 karakter.',
        ]);

        $user  = $request->user();
        $model = LearningAccess::course($user, $course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        if (! $model->qna && $user->role !== 'admin') {
            return $this->fail('Diskusi tidak diaktifkan untuk kursus ini.', 403);
        }

        $lessonId = $data['lesson_id'] ?? null;

        if ($lessonId !== null && ! CourseLesson::query()->where('id', $lessonId)->where('course_id', $model->id)->exists()) {
            return $this->fail('Materi tidak ditemukan di kursus ini.', 422, [
                'errors' => ['lesson_id' => ['Materi tidak ditemukan di kursus ini.']],
            ]);
        }

        $thread = DiscussionThread::create([
            'user_id'   => $user->id,
            'course_id' => $model->id,
            'lesson_id' => $lessonId,
            'title'     => trim($data['title']),
            'body'      => trim($data['body']),
        ]);

        $thread->load(['user:id,name,image,role', 'lesson:id,title'])->loadCount('replies');

        return $this->created(LearningPresenter::thread($thread, $user), 'Pertanyaan berhasil dikirim.');
    }

    public function show(Request $request, DiscussionThread $thread): JsonResponse
    {
        $user = $request->user();

        if (! LearningAccess::canAccess($user, (int) $thread->course_id)) {
            return $this->fail('Kamu belum memiliki akses ke kursus ini.', 403);
        }

        $thread->load([
            'user:id,name,image,role',
            'lesson:id,title',
            'course:id,title,slug,qna',
            'replies' => fn($q) => $q->with('user:id,name,image,role')->orderByDesc('is_answer')->orderBy('id'),
        ])->loadCount('replies');

        return $this->ok([
            'thread'    => LearningPresenter::thread($thread, $user),
            'course'    => $thread->course ? [
                'id'    => (int) $thread->course->id,
                'title' => $thread->course->title,
                'slug'  => $thread->course->slug,
            ] : null,
            'replies'   => $thread->replies->map(fn($r) => LearningPresenter::reply($r, $user))->values(),
            'can_reply' => (bool) ($thread->course?->qna) || $user->role === 'admin',
            'can_mark_answer' => (int) $thread->user_id === (int) $user->id,
        ]);
    }

    public function destroy(Request $request, DiscussionThread $thread): JsonResponse
    {
        if (! LearningPresenter::canModerate($thread->user_id, $request->user())) {
            return $this->fail('Kamu tidak berhak menghapus diskusi ini.', 403);
        }

        $thread->delete();

        return $this->ok(null, 'Diskusi berhasil dihapus.');
    }

    public function reply(Request $request, DiscussionThread $thread): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'body.required' => 'Balasan wajib diisi.',
            'body.min'      => 'Balasan terlalu pendek.',
            'body.max'      => 'Balasan maksimal 2000 karakter.',
        ]);

        $user = $request->user();
        $thread->loadMissing('course:id,title,slug,qna');

        if (! LearningAccess::canAccess($user, (int) $thread->course_id)) {
            return $this->fail('Kamu belum memiliki akses ke kursus ini.', 403);
        }

        if (! ($thread->course?->qna) && $user->role !== 'admin') {
            return $this->fail('Diskusi tidak diaktifkan untuk kursus ini.', 403);
        }

        $reply = DB::transaction(function () use ($thread, $user, $data) {
            $reply = DiscussionReply::create([
                'user_id'   => $user->id,
                'thread_id' => $thread->id,
                'body'      => trim($data['body']),
            ]);

            // Beri tahu penanya bila yang membalas orang lain.
            if ((int) $thread->user_id !== (int) $user->id && $thread->course !== null) {
                Notification::create([
                    'user_id' => $thread->user_id,
                    'title'   => 'Pertanyaanmu dibalas',
                    'message' => $user->name . ' membalas: "' . mb_strimwidth($thread->title, 0, 80, '...') . '"',
                    'url'     => '/dashboard/learn/' . $thread->course->slug,
                ]);
            }

            return $reply;
        });

        $reply->load('user:id,name,image,role');

        return $this->created(LearningPresenter::reply($reply, $user), 'Balasan berhasil dikirim.');
    }

    public function markAnswer(Request $request, DiscussionReply $reply): JsonResponse
    {
        $reply->loadMissing('thread');
        $thread = $reply->thread;

        if ($thread === null || (int) $thread->user_id !== (int) $request->user()->id) {
            return $this->fail('Hanya pembuat pertanyaan yang bisa memilih jawaban terbaik.', 403);
        }

        DB::transaction(fn() => $reply->markAsAnswer());

        return $this->ok(['thread_id' => (int) $thread->id, 'reply_id' => (int) $reply->id], 'Jawaban terbaik dipilih.');
    }

    public function destroyReply(Request $request, DiscussionReply $reply): JsonResponse
    {
        if (! LearningPresenter::canModerate($reply->user_id, $request->user())) {
            return $this->fail('Kamu tidak berhak menghapus balasan ini.', 403);
        }

        $reply->loadMissing('thread');
        $thread    = $reply->thread;
        $wasAnswer = (bool) $reply->is_answer;

        DB::transaction(function () use ($reply, $thread, $wasAnswer) {
            $reply->delete();

            // Jawaban terbaik dihapus -> pertanyaan kembali belum terjawab.
            if ($wasAnswer && $thread !== null) {
                $thread->update(['is_solved' => false]);
            }
        });

        return $this->ok(null, 'Balasan berhasil dihapus.');
    }
}