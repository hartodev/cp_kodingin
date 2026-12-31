<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Shop\AddToCartRequest;
use App\Models\Cart;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Models\Wishlist;
use App\Support\OrderFlow;
use App\Support\ShopPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Keranjang (wajib login).
 *
 *   GET    /api/v1/shop/summary     jumlah keranjang, wishlist, order aktif (untuk badge)
 *   GET    /api/v1/cart
 *   POST   /api/v1/cart             {course_id}
 *   DELETE /api/v1/cart/{course}    hapus satu kursus (id kursus)
 *   DELETE /api/v1/cart             kosongkan
 */
class CartController extends ApiController
{
    public function summary(Request $request): JsonResponse
    {
        return $this->ok(self::counts($request->user()));
    }

    public function index(Request $request): JsonResponse
    {
        return $this->ok($this->cartPayload($request->user()));
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        /** @var User $user */
        $user   = $request->user();
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ($reason = OrderFlow::blockReason($user, $course)) {
            return $this->fail($reason, 422);
        }

        $cart = Cart::firstOrCreate(['user_id' => $user->id, 'course_id' => $course->id]);

        $message = $cart->wasRecentlyCreated
            ? 'Kursus ditambahkan ke keranjang.'
            : 'Kursus sudah ada di keranjang.';

        return $this->ok(self::counts($user), $message);
    }

    public function destroy(Request $request, int $course): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $deleted = Cart::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course)
            ->delete();

        if ($deleted === 0) {
            return $this->fail('Kursus tidak ada di keranjang.', 404);
        }

        return $this->ok($this->cartPayload($user), 'Kursus dihapus dari keranjang.');
    }

    public function clear(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Cart::query()->where('user_id', $user->id)->delete();

        return $this->ok($this->cartPayload($user), 'Keranjang dikosongkan.');
    }

    /** Isi keranjang + tanda kursus yang tidak bisa dipesan (sudah dimiliki, nonaktif, dalam order). */
    private function cartPayload(User $user): array
    {
        $carts = Cart::query()
            ->with(['course.category:id,name,slug', 'course.level:id,name,slug'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->filter(fn(Cart $cart) => $cart->course !== null)
            ->values();

        $enrolled = OrderFlow::enrolledCourseIds($user);
        $open     = OrderFlow::openOrderCourseIds($user);

        $items = $carts->map(function (Cart $cart) use ($user, $enrolled, $open) {
            $reason = OrderFlow::blockReason($user, $cart->course, $enrolled, $open);

            return [
                'id'                 => (int) $cart->id,
                'course'             => ShopPresenter::course($cart->course),
                'added_at'           => $cart->created_at?->toIso8601String(),
                'available'          => $reason === null,
                'unavailable_reason' => $reason,
            ];
        });

        $available = $items->where('available', true);

        return [
            'items'              => $items->values(),
            'count'              => $items->count(),
            'available_count'    => $available->count(),
            'requires_subscribe' => $available->contains(fn($item) => $item['course']['require_youtube_subscribe']),
            'checkout'           => OrderFlow::checkoutOptions($carts->filter(
                fn(Cart $cart) => OrderFlow::blockReason($user, $cart->course, $enrolled, $open) === null
            )->map(fn(Cart $cart) => $cart->course)->values()),
            'youtube'            => ShopPresenter::youtube(),
        ];
    }

    /** Angka untuk badge ikon keranjang / wishlist / order. */
    public static function counts(User $user): array
    {
        return [
            'cart_count'          => Cart::query()->where('user_id', $user->id)->count(),
            'wishlist_count'      => Wishlist::query()->where('user_id', $user->id)->count(),
            'active_orders_count' => Order::query()
                ->where('user_id', $user->id)
                ->whereIn('status', OrderFlow::ACTIVE_STATUSES)
                ->count(),
        ];
    }
}