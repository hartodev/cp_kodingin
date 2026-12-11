<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Content\BlogCommentRequest;
use App\Models\Blog;
use App\Models\BlogBlock;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\User;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Blog. Membaca publik; komentar wajib login.
 *
 *   GET    /api/v1/blog/categories
 *   GET    /api/v1/blog?q=&category=&page=
 *   GET    /api/v1/blog/{slug}
 *   GET    /api/v1/blog/{slug}/comments?page=
 *   POST   /api/v1/blog/{slug}/comments         {comment}   (login)
 *   DELETE /api/v1/blog/comments/{id}                       (login, pemilik / admin)
 *
 * Blok isi: type "text" (content = HTML/teks dari editor admin, content_text = teks polos)
 * dan type "image" (image_url + caption).
 */
class BlogController extends ApiController
{
    public function categories(): JsonResponse
    {
        $items = BlogCategory::query()
            ->active()
            ->withCount(['blogs' => fn($q) => $q->where('status', true)])
            ->orderBy('name')
            ->get()
            ->map(fn(BlogCategory $c) => [
                'id'          => (int) $c->id,
                'name'        => $c->name,
                'slug'        => $c->slug,
                'blogs_count' => (int) $c->blogs_count,
            ])
            ->values();

        return $this->ok(['items' => $items]);
    }

    public function index(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'q'        => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        $search = trim((string) ($params['q'] ?? ''));

        $paginator = $this->baseQuery()
            ->when($search !== '', function (Builder $q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn(Builder $w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->when(! empty($params['category']), fn(Builder $q) => $q->whereHas(
                'category',
                fn(Builder $c) => $c->where('slug', $params['category'])
            ))
            ->latest('id')
            ->paginate((int) ($params['per_page'] ?? 10))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn(Blog $b) => self::card($b))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $blog = $this->baseQuery()->with('blocks')->where('slug', $slug)->first();

        if ($blog === null) {
            return $this->fail('Artikel tidak ditemukan.', 404);
        }

        $related = $this->baseQuery()
            ->where('id', '!=', $blog->id)
            ->where('blog_category_id', $blog->blog_category_id)
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn(Blog $b) => self::card($b))
            ->values();

        $card  = self::card($blog);
        $words = $blog->blocks
            ->where('type', 'text')
            ->sum(fn(BlogBlock $block) => str_word_count(self::plain((string) $block->content)));

        if ($words > 0) {
            $card['reading_minutes'] = max(1, (int) ceil($words / 200));
        }

        return $this->ok($card + [
            'seo_description' => $blog->seo_description,
            'blocks'          => $blog->blocks->map(fn(BlogBlock $block) => self::block($block))->values(),
            'related'         => $related,
            'share_url'       => url('/blog/' . $blog->slug),
        ]);
    }

    public function comments(Request $request, string $slug): JsonResponse
    {
        $blog = Blog::query()->where('status', true)->where('slug', $slug)->first();

        if ($blog === null) {
            return $this->fail('Artikel tidak ditemukan.', 404);
        }

        $params = validator($request->query(), [
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        /** @var User|null $viewer token opsional */
        $viewer = auth('sanctum')->user();

        $paginator = BlogComment::query()
            ->with('user:id,name,image,role')
            ->where('blog_id', $blog->id)
            ->where('status', true)
            ->latest('id')
            ->paginate((int) ($params['per_page'] ?? 20))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn(BlogComment $c) => self::comment($c, $viewer))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'can_comment'  => $viewer !== null,
        ]);
    }

    public function storeComment(BlogCommentRequest $request, string $slug): JsonResponse
    {
        $blog = Blog::query()->where('status', true)->where('slug', $slug)->first();

        if ($blog === null) {
            return $this->fail('Artikel tidak ditemukan.', 404);
        }

        /** @var User $user */
        $user = $request->user();

        $comment = BlogComment::create([
            'user_id' => $user->id,
            'blog_id' => $blog->id,
            'comment' => $request->validated('comment'),
            'status'  => true,
        ]);

        $comment->setRelation('user', $user);

        return $this->created(self::comment($comment, $user), 'Komentar berhasil dikirim.');
    }

    public function destroyComment(Request $request, int $comment): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $model = BlogComment::query()->find($comment);

        if ($model === null) {
            return $this->fail('Komentar tidak ditemukan.', 404);
        }

        if ((int) $model->user_id !== (int) $user->id && $user->role !== 'admin') {
            return $this->fail('Kamu tidak berhak menghapus komentar ini.', 403);
        }

        $model->delete();

        return $this->ok(null, 'Komentar dihapus.');
    }

    /** Blog aktif dengan relasi untuk kartu. */
    private function baseQuery(): Builder
    {
        return Blog::query()
            ->with(['category:id,name,slug', 'user:id,name,image'])
            ->withCount(['comments' => fn($q) => $q->where('status', true)])
            ->where('status', true);
    }

    public static function card(Blog $blog): array
    {
        $text = self::plain((string) $blog->description);

        return [
            'id'              => (int) $blog->id,
            'title'           => $blog->title,
            'slug'            => $blog->slug,
            'image_url'       => MediaUrl::make($blog->image),
            'excerpt'         => Str::limit(preg_replace('/\s+/', ' ', $text) ?? $text, 180),
            'reading_minutes' => max(1, (int) ceil(str_word_count($text) / 200)),
            'category'        => $blog->category ? [
                'name' => $blog->category->name,
                'slug' => $blog->category->slug,
            ] : null,
            'author'          => [
                'name'      => $blog->user?->name ?? 'Admin',
                'image_url' => MediaUrl::make($blog->user?->image),
            ],
            'comments_count'  => (int) ($blog->comments_count ?? 0),
            'published_at'    => $blog->created_at?->toIso8601String(),
            'updated_at'      => $blog->updated_at?->toIso8601String(),
        ];
    }

    private static function block(BlogBlock $block): array
    {
        if ($block->type === 'image') {
            return [
                'id'        => (int) $block->id,
                'type'      => 'image',
                'image_url' => MediaUrl::make($block->image),
                'caption'   => $block->caption,
            ];
        }

        $content = (string) $block->content;

        return [
            'id'           => (int) $block->id,
            'type'         => 'text',
            'content'      => $content,
            'content_text' => self::plain($content),
            'is_html'      => $content !== strip_tags($content),
        ];
    }

    private static function comment(BlogComment $comment, ?User $viewer): array
    {
        $isMine = $viewer !== null && (int) $comment->user_id === (int) $viewer->id;

        return [
            'id'         => (int) $comment->id,
            'comment'    => $comment->comment,
            'user'       => [
                'name'      => $comment->user?->name ?? 'Pengguna',
                'image_url' => MediaUrl::make($comment->user?->image),
                'is_admin'  => $comment->user?->role === 'admin',
            ],
            'is_mine'    => $isMine,
            'can_delete' => $isMine || $viewer?->role === 'admin',
            'created_at' => $comment->created_at?->toIso8601String(),
        ];
    }

    /** HTML -> teks polos satu spasi (untuk ringkasan / pencarian). */
    private static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/li|/h[1-6])\b[^>]*>#i', "\n", $html) ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}