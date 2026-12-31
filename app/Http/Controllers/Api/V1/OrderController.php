<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Shop\CheckoutRequest;
use App\Http\Requests\Api\Shop\SubmitVerificationRequest;
use App\Models\Cart;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Models\YoutubeVerification;
use App\Services\Payment\PaymentException;
use App\Support\OrderFlow;
use App\Support\ShopPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Checkout, order, dan verifikasi subscribe YouTube (wajib login).
 *
 *   POST /api/v1/checkout                      {course_ids?: [], method?: youtube|qris}
 *   POST /api/v1/orders/{order}/pay             buat / ambil QR QRIS aktif (W4.2)
 *   GET  /api/v1/orders?status=all|active|verified|cancelled&page=
 *   GET  /api/v1/orders/{order}
 *   POST /api/v1/orders/{order}/cancel          {back_to_cart?: bool}
 *   POST /api/v1/orders/{order}/verification    multipart: youtube_channel_name, youtube_channel_url, proof_image
 *
 * Order milik pengguna lain dijawab 404.
 */
class OrderController extends ApiController
{
    private const RELATIONS = [
        'items.course.category:id,name,slug',
        'items.course.level:id,name,slug',
        'youtubeVerification',
    ];

    private const FILTERS = [
        'active'    => OrderFlow::ACTIVE_STATUSES,
        'verified'  => ['verified'],
        'cancelled' => ['cancelled'],
    ];

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $ids  = $request->validated('course_ids');

        if ($ids === null) {
            $ids = Cart::query()->where('user_id', $user->id)->pluck('course_id')->all();
        }

        if (count($ids) === 0) {
            return $this->fail('Keranjang kamu kosong. Tambahkan kursus terlebih dahulu.', 422);
        }

        if (count($ids) > CheckoutRequest::MAX_ITEMS) {
            return $this->fail('Maksimal ' . CheckoutRequest::MAX_ITEMS . ' kursus dalam satu order.', 422);
        }

        $courses  = Course::query()->whereIn('id', $ids)->get();
        $enrolled = OrderFlow::enrolledCourseIds($user);
        $open     = OrderFlow::openOrderCourseIds($user);

        $blocked = $courses
            ->map(fn(Course $c) => [
                'course_id' => (int) $c->id,
                'title'     => $c->title,
                'reason'    => OrderFlow::blockReason($user, $c, $enrolled, $open),
            ])
            ->filter(fn($row) => $row['reason'] !== null)
            ->values();

        if ($blocked->isNotEmpty()) {
            $first = $blocked->first();

            return $this->fail('"' . $first['title'] . '": ' . $first['reason'], 422, [
                'blocked' => $blocked,
            ]);
        }

        [$method, $error] = OrderFlow::resolveMethod($courses, $request->validated('method'));
        if ($method === null) {
            return $this->fail($error, 422, ['checkout' => OrderFlow::checkoutOptions($courses)]);
        }

        $order = OrderFlow::createOrder($user, $courses, $method);

        $message = match (true) {
            $order->status === 'verified' => 'Kursus berhasil ditambahkan. Selamat belajar!',
            $order->isQris()              => 'Order berhasil dibuat. Silakan bayar dengan QRIS.',
            default                       => 'Order berhasil dibuat. Silakan lanjutkan verifikasi subscribe YouTube.',
        };

        if ($order->isQris()) {
            try {
                OrderFlow::startPayment($order);
            } catch (PaymentException $e) {
                $message = 'Order dibuat, tetapi QR belum bisa dibuat: ' . $e->getMessage() . ' Coba bayar lagi dari detail order.';
            }
        }

        return $this->created(ShopPresenter::orderDetail($this->load($order)), $message);
    }

    public function index(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'status'   => ['nullable', Rule::in(['all', 'active', 'verified', 'cancelled'])],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ], [
            'status.in' => 'Filter status tidak dikenal. Pilihan: all, active, verified, cancelled.',
        ])->validate();

        $status = $params['status'] ?? 'all';

        $paginator = Order::query()
            ->with(self::RELATIONS)
            ->where('user_id', $request->user()->id)
            ->when(isset(self::FILTERS[$status]), fn($q) => $q->whereIn('status', self::FILTERS[$status]))
            ->latest('id')
            ->paginate((int) ($params['per_page'] ?? 10))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn(Order $o) => ShopPresenter::order($o))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ]);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $model = $this->find($request->user(), $order);

        if ($model === null) {
            return $this->fail('Order tidak ditemukan.', 404);
        }

        return $this->ok(ShopPresenter::orderDetail($model));
    }

    public function cancel(Request $request, int $order): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $model = $this->find($user, $order);

        if ($model === null) {
            return $this->fail('Order tidak ditemukan.', 404);
        }

        if (! OrderFlow::canCancel($model)) {
            return $this->fail(
                $model->status === 'waiting_verification'
                    ? 'Order sedang diverifikasi admin dan tidak bisa dibatalkan.'
                    : 'Order ini tidak bisa dibatalkan.',
                422
            );
        }

        $backToCart = $request->boolean('back_to_cart');

        OrderFlow::cancel($model, $user, $backToCart);

        return $this->ok(
            ShopPresenter::orderDetail($this->load($model)),
            $backToCart ? 'Order dibatalkan. Kursus dikembalikan ke keranjang.' : 'Order dibatalkan.'
        );
    }

    /** QR QRIS untuk order: QR aktif dipakai lagi, QR kedaluwarsa diganti baru. */
    public function pay(Request $request, int $order): JsonResponse
    {
        $model = $this->find($request->user(), $order);

        if ($model === null) {
            return $this->fail('Order tidak ditemukan.', 404);
        }

        if (! OrderFlow::canPay($model)) {
            return $this->fail($model->status === 'verified' ? 'Order ini sudah lunas.' : 'Order ini tidak dibayar dengan QRIS.', 422);
        }

        try {
            OrderFlow::startPayment($model);
        } catch (PaymentException $e) {
            return $this->fail($e->getMessage(), 503);
        }

        return $this->ok(ShopPresenter::orderDetail($this->load($model)), 'Silakan scan QRIS untuk membayar.');
    }

    public function submitVerification(SubmitVerificationRequest $request, int $order): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $model = $this->find($user, $order);

        if ($model === null) {
            return $this->fail('Order tidak ditemukan.', 404);
        }

        if (! OrderFlow::canSubmitVerification($model)) {
            return $this->fail($this->submitBlockedMessage($model), 422);
        }

        $path = $request->file('proof_image')->store('verifications', 'public');

        if ($path === false) {
            return $this->fail('Gambar gagal disimpan. Coba lagi.', 500);
        }

        $oldProof = null;

        try {
            $ok = DB::transaction(function () use ($request, $model, $user, $path, &$oldProof) {
                // Kunci baris order agar dua kiriman bersamaan tidak sama-sama lolos.
                $locked = Order::query()->whereKey($model->id)->lockForUpdate()->first();
                $locked?->load('youtubeVerification');

                if ($locked === null || ! OrderFlow::canSubmitVerification($locked)) {
                    return false;
                }

                $data = [
                    'youtube_channel_name' => $request->validated('youtube_channel_name'),
                    'youtube_channel_url'  => $request->validated('youtube_channel_url'),
                    'proof_image'          => $path,
                    'status'               => 'pending',
                    'admin_note'           => null,
                    'verified_by'          => null,
                    'verified_at'          => null,
                ];

                // Kirim ulang setelah ditolak: catatan lama dipakai lagi (satu order satu verifikasi).
                if ($locked->youtubeVerification) {
                    $oldProof = $locked->youtubeVerification->proof_image;
                    $locked->youtubeVerification->update($data);
                } else {
                    YoutubeVerification::create($data + [
                        'user_id'  => $user->id,
                        'order_id' => $locked->id,
                    ]);
                }

                $locked->update(['status' => 'waiting_verification', 'admin_note' => null]);

                return true;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if (! $ok) {
            Storage::disk('public')->delete($path);

            return $this->fail($this->submitBlockedMessage($this->load($model)), 422);
        }

        if ($oldProof && $oldProof !== $path && str_starts_with(ltrim($oldProof, '/'), 'verifications/')) {
            Storage::disk('public')->delete(ltrim($oldProof, '/'));
        }

        return $this->ok(
            ShopPresenter::orderDetail($this->load($model)),
            'Bukti verifikasi berhasil dikirim! Admin akan memeriksa dalam 1x24 jam.'
        );
    }

    private function find(User $user, int $id): ?Order
    {
        return Order::query()
            ->with(self::RELATIONS)
            ->where('user_id', $user->id)
            ->find($id);
    }

    private function load(Order $order): Order
    {
        return $order->fresh(self::RELATIONS) ?? $order;
    }

    private function submitBlockedMessage(Order $order): string
    {
        if ($order->isQris()) {
            return 'Order ini dibayar dengan QRIS, bukan subscribe YouTube.';
        }

        return match ($order->status) {
            'waiting_verification' => 'Bukti verifikasi sudah dikirim. Tunggu pemeriksaan admin.',
            'verified'             => 'Order ini sudah terverifikasi.',
            'cancelled'            => 'Order ini sudah dibatalkan.',
            default                => 'Order ini sudah diproses sebelumnya.',
        };
    }
}