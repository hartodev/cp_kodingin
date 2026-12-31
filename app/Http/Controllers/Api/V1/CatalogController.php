<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\CatalogCoursesRequest;
use App\Http\Resources\Api\Catalog\CourseCardResource;
use App\Http\Resources\Api\Catalog\ReviewResource;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseLevel;
use App\Models\Order;
use App\Models\Review;
use App\Models\Tag;
use App\Models\User;
use App\Support\CatalogQuery;
use App\Support\LessonSource;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Katalog kursus publik (tanpa login). Jika permintaan membawa token, bagian "viewer"
 * berisi status pengguna terhadap kursus (sudah terdaftar, di keranjang, di wishlist).
 *
 *   GET /api/v1/catalog/filters
 *   GET /api/v1/catalog/courses?q=&category=&level=&tag=&sort=&page=&per_page=
 *   GET /api/v1/catalog/courses/{slug}
 *   GET /api/v1/catalog/courses/{slug}/reviews?page=&per_page=
 *
 * Link materi hanya dikirim untuk materi pratinjau (is_preview). Materi lain
 * hanya bisa dibuka lewat API belajar oleh pengguna yang terdaftar.
 */
class CatalogController extends ApiController
{
    private const SORT_LABELS = [
        'latest'  => 'Terbaru',
        'popular' => 'Terpopuler',
        'rating'  => 'Rating tertinggi',
        'title'   => 'Judul A-Z',
    ];

    public function filters(): JsonResponse
    {
        $activeCourses = fn($q) => $q->where('status', 'active');

        $categories = CourseCategory::query()
            ->active()
            ->withCount(['courses as courses_count' => $activeCourses])
            ->orderBy('name')
            ->get()
            ->map(fn(CourseCategory $c) => [
                'id'            => (int) $c->id,
                'name'          => $c->name,
                'slug'          => $c->slug,
                'icon'          => $c->icon,
                'image_url'     => MediaUrl::make($c->image),
                'courses_count' => (int) $c->courses_count,
            ])
            ->values();

        $levels = CourseLevel::query()
            ->withCount(['courses as courses_count' => $activeCourses])
            ->orderBy('id')
            ->get()
            ->map(fn(CourseLevel $l) => [
                'id'            => (int) $l->id,
                'name'          => $l->name,
                'slug'          => $l->slug,
                'courses_count' => (int) $l->courses_count,
            ])
            ->values();

        $tags = Tag::query()
            ->withCount(['courses as courses_count' => $activeCourses])
            ->orderBy('name')
            ->get()
            ->map(fn(Tag $t) => [
                'id'            => (int) $t->id,
                'name'          => $t->name,
                'slug'          => $t->slug,
                'courses_count' => (int) $t->courses_count,
            ])
            ->values();

        $sorts = collect(self::SORT_LABELS)
            ->map(fn($label, $key) => ['key' => $key, 'label' => $label])
            ->values();

        return $this->ok(compact('categories', 'levels', 'tags', 'sorts'));
    }

    public function courses(CatalogCoursesRequest $request): JsonResponse
    {
        $params  = $request->validated();
        $q       = trim((string) ($params['q'] ?? ''));
        $sort    = $params['sort'] ?? 'latest';
        $perPage = (int) ($params['per_page'] ?? 12);

        $query = CatalogQuery::courses()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . CatalogQuery::escapeLike($q) . '%';

                $query->where(function ($w) use ($like) {
                    $w->where('courses.title', 'like', $like)
                        ->orWhere('courses.seo_description', 'like', $like)
                        ->orWhere('courses.description', 'like', $like);
                });
            })
            ->when($params['category'] ?? null, fn($query, $slug) => $query->whereHas('category', fn($c) => $c->where('slug', $slug)))
            ->when($params['level'] ?? null, fn($query, $slug) => $query->whereHas('level', fn($l) => $l->where('slug', $slug)))
            ->when($params['tag'] ?? null, fn($query, $slug) => $query->whereHas('tags', fn($t) => $t->where('slug', $slug)));

        match ($sort) {
            'popular' => $query->orderByDesc('students_count')->orderByDesc('courses.id'),
            'rating'  => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count')->orderByDesc('courses.id'),
            'title'   => $query->orderBy('courses.title'),
            default   => $query->orderByDesc('courses.id'),
        };

        $paginator = $query->paginate($perPage)->withQueryString();

        return $this->paginated($paginator, CourseCardResource::class);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $course = CatalogQuery::courses()
            ->where('courses.slug', $slug)
            ->with([
                'user:id,name,headline,image',
                'tags:id,name,slug',
                'chapters' => fn($q) => $q->where('status', true),
                'chapters.lessons' => fn($q) => $q->where('status', true),
            ])
            ->first();

        if ($course === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $chapters = $course->chapters
            ->filter(fn($chapter) => $chapter->lessons->isNotEmpty())
            ->values()
            ->map(fn($chapter) => [
                'id'            => (int) $chapter->id,
                'title'         => $chapter->title,
                'lessons_count' => $chapter->lessons->count(),
                'lessons'       => $chapter->lessons->map(fn($lesson) => [
                    'id'         => (int) $lesson->id,
                    'title'      => $lesson->title,
                    'slug'       => $lesson->slug,
                    'file_type'  => $lesson->file_type,
                    'storage'    => $lesson->storage,
                    'duration'   => $lesson->duration,
                    'is_preview' => (bool) $lesson->is_preview,
                    'source'     => $lesson->is_preview ? LessonSource::make($lesson->storage, $lesson->file_path) : null,
                ])->values(),
            ]);

        $previewCount = $chapters->sum(fn($chapter) => collect($chapter['lessons'])->where('is_preview', true)->count());

        $latestReviews = Review::query()
            ->with('user:id,name,headline,image')
            ->where('course_id', $course->id)
            ->where('status', true)
            ->latest()
            ->limit(5)
            ->get();

        $breakdown = Review::query()
            ->where('course_id', $course->id)
            ->where('status', true)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $related = CatalogQuery::courses()
            ->where('courses.id', '!=', $course->id)
            ->when($course->category_id, fn($q, $categoryId) => $q->where('courses.category_id', $categoryId))
            ->orderByDesc('students_count')
            ->orderByDesc('courses.id')
            ->limit(4)
            ->get();

        $description = (string) $course->description;

        return $this->ok([
            'course'           => (new CourseCardResource($course))->resolve($request) + [
                'description_html'          => $description !== '' ? $description : null,
                'description_text'          => $this->plainText($description),
                'demo_video'                => LessonSource::make($course->demo_video_storage, $course->demo_video_source),
                'qna'                       => (bool) $course->qna,
                'require_youtube_subscribe' => (bool) $course->require_youtube_subscribe,
                'preview_count'             => (int) $previewCount,
            ] + \App\Support\ShopPresenter::access($course) + [
                'tags'                      => $course->tags->map(fn($t) => [
                    'id'   => (int) $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                ])->values(),
                'instructor'                => $course->user ? [
                    'name'      => $course->user->name,
                    'headline'  => $course->user->headline,
                    'image_url' => MediaUrl::make($course->user->image),
                ] : null,
            ],
            'chapters'         => $chapters,
            'reviews'          => ReviewResource::collection($latestReviews)->resolve($request),
            'rating_breakdown' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn($star) => [(string) $star => (int) ($breakdown[$star] ?? 0)]),
            'related'          => CourseCardResource::collection($related)->resolve($request),
            'viewer'           => $this->viewer($request->user('sanctum'), $course),
        ]);
    }

    public function reviews(Request $request, string $slug): JsonResponse
    {
        $params = validator($request->query(), [
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        $courseId = Course::query()->where('slug', $slug)->where('status', 'active')->value('id');

        if ($courseId === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $paginator = Review::query()
            ->with('user:id,name,headline,image')
            ->where('course_id', $courseId)
            ->where('status', true)
            ->latest()
            ->paginate((int) ($params['per_page'] ?? 10))
            ->withQueryString();

        return $this->paginated($paginator, ReviewResource::class);
    }

    /** Status pengguna yang login terhadap kursus ini (tamu: semua false). */
    private function viewer(?User $user, Course $course): array
    {
        if ($user === null) {
            return [
                'is_logged_in'     => false,
                'is_enrolled'      => false,
                'in_cart'          => false,
                'in_wishlist'      => false,
                'pending_order_id' => null,
                'my_review'        => null,
            ];
        }

        $myReview = Review::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        // Order yang masih berjalan untuk kursus ini (menunggu subscribe / verifikasi admin).
        $pendingOrderId = Order::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'waiting_verification'])
            ->whereHas('items', fn($q) => $q->where('course_id', $course->id))
            ->latest('id')
            ->value('id');

        return [
            'is_logged_in'     => true,
            'is_enrolled'      => $user->isEnrolled($course->id),
            'in_cart'          => $user->isInCart($course->id),
            'in_wishlist'      => $user->isWishlisted($course->id),
            'pending_order_id' => $pendingOrderId === null ? null : (int) $pendingOrderId,
            'my_review'        => $myReview ? [
                'id'        => (int) $myReview->id,
                'rating'    => (int) $myReview->rating,
                'review'    => $myReview->review,
                'is_active' => (bool) $myReview->status,
            ] : null,
        ];
    }

    private function plainText(string $html): ?string
    {
        if ($html === '') {
            return null;
        }

        $html = preg_replace('#<(br|/p|/div|/li|/h[1-6])\s*/?>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n\s*\n+/", "\n\n", $text) ?? $text;

        return trim($text) === '' ? null : trim($text);
    }
}