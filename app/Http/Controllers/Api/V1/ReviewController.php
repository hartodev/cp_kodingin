<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Content\ReviewRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ulasan kursus milik pengguna (wajib login, hanya peserta yang terdaftar).
 *
 *   PUT    /api/v1/courses/{slug}/review   {rating, review}   buat atau ubah
 *   DELETE /api/v1/courses/{slug}/review
 *
 * Satu pengguna satu ulasan per kursus (unik user_id + course_id).
 * Ulasan yang dinonaktifkan admin tetap bisa diubah, tetapi status tidak diubah dari sini.
 */
class ReviewController extends ApiController
{
    public function upsert(ReviewRequest $request, string $course): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $model = Course::query()->where('slug', $course)->first();

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        if (! $this->isEnrolled($user, $model)) {
            return $this->fail('Kamu harus terdaftar di kursus ini untuk memberi ulasan.', 403);
        }

        $review = Review::query()->firstOrNew(['user_id' => $user->id, 'course_id' => $model->id]);
        $isNew  = ! $review->exists;

        $review->fill([
            'rating' => (int) $request->validated('rating'),
            'review' => $request->validated('review'),
        ]);

        if ($isNew) {
            $review->status = true;
        }

        $review->save();

        return $this->ok(
            $this->payload($model, $review),
            $isNew ? 'Ulasan berhasil dikirim. Terima kasih!' : 'Ulasan berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, string $course): JsonResponse
    {
        $model = Course::query()->where('slug', $course)->first();

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $deleted = Review::query()
            ->where('user_id', $request->user()->id)
            ->where('course_id', $model->id)
            ->delete();

        if ($deleted === 0) {
            return $this->fail('Kamu belum memberi ulasan untuk kursus ini.', 404);
        }

        return $this->ok($this->payload($model, null), 'Ulasan dihapus.');
    }

    private function isEnrolled(User $user, Course $course): bool
    {
        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('have_access', true)
            ->exists();
    }

    /** Ulasan saya + ringkasan rating kursus terbaru (hanya ulasan aktif). */
    private function payload(Course $course, ?Review $review): array
    {
        $stats = Review::query()
            ->where('course_id', $course->id)
            ->where('status', true)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();

        return [
            'my_review' => $review ? [
                'id'        => (int) $review->id,
                'rating'    => (int) $review->rating,
                'review'    => $review->review,
                'is_active' => (bool) $review->status,
            ] : null,
            'rating'    => [
                'average' => round((float) ($stats?->average ?? 0), 1),
                'count'   => (int) ($stats?->total ?? 0),
            ],
        ];
    }
}