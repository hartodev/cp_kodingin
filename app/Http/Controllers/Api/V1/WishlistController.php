<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\Catalog\CourseCardResource;
use App\Models\Cart;
use App\Models\Course;
use App\Models\User;
use App\Models\Wishlist;
use App\Support\CatalogQuery;
use App\Support\OrderFlow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Wishlist (wajib login). Kursus memakai bentuk kartu katalog (CourseCardResource).
 *
 *   GET    /api/v1/wishlist?page=&per_page=
 *   POST   /api/v1/wishlist/{course}/toggle         tambah / hapus (id kursus)
 *   DELETE /api/v1/wishlist/{course}
 *   POST   /api/v1/wishlist/{course}/move-to-cart   pindah ke keranjang
 */
class WishlistController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        $userId = (int) $request->user()->id;

        // Hanya kursus aktif. Urut dari yang terakhir ditambahkan.
        $paginator = CatalogQuery::courses()
            ->whereHas('wishlists', fn($q) => $q->where('user_id', $userId))
            ->orderByDesc(
                Wishlist::query()
                    ->select('created_at')
                    ->whereColumn('wishlists.course_id', 'courses.id')
                    ->where('wishlists.user_id', $userId)
                    ->limit(1)
            )
            ->orderByDesc('courses.id')
            ->paginate((int) ($params['per_page'] ?? 12))
            ->withQueryString();

        return $this->paginated($paginator, CourseCardResource::class);
    }

    public function toggle(Request $request, int $course): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $model = Course::query()->find($course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        $deleted = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('course_id', $model->id)
            ->delete();

        if ($deleted === 0) {
            if ($model->status !== 'active') {
                return $this->fail('Kursus sudah tidak tersedia.', 422);
            }

            Wishlist::firstOrCreate(['user_id' => $user->id, 'course_id' => $model->id]);
        }

        $inWishlist = $deleted === 0;

        return $this->ok(
            ['in_wishlist' => $inWishlist] + CartController::counts($user),
            $inWishlist ? 'Kursus ditambahkan ke wishlist.' : 'Kursus dihapus dari wishlist.'
        );
    }

    public function destroy(Request $request, int $course): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Wishlist::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course)
            ->delete();

        return $this->ok(['in_wishlist' => false] + CartController::counts($user), 'Kursus dihapus dari wishlist.');
    }

    public function moveToCart(Request $request, int $course): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $model = Course::query()->find($course);

        if ($model === null) {
            return $this->fail('Kursus tidak ditemukan.', 404);
        }

        if ($reason = OrderFlow::blockReason($user, $model)) {
            return $this->fail($reason, 422);
        }

        Cart::firstOrCreate(['user_id' => $user->id, 'course_id' => $model->id]);

        Wishlist::query()
            ->where('user_id', $user->id)
            ->where('course_id', $model->id)
            ->delete();

        return $this->ok(['in_wishlist' => false] + CartController::counts($user), 'Kursus dipindahkan ke keranjang.');
    }
}