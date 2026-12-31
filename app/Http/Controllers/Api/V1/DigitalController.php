<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\DigitalOrder;
use App\Models\DigitalProduct;
use App\Services\Digital\DigitalService;
use App\Support\DigitalPresenter;
use App\Support\PaymentPresenter;
use App\Support\Rinova;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Rinova Digital API (W7.1).
 *   GET  /api/v1/digital/products?category=&q=        (publik)
 *   GET  /api/v1/digital/products/{slug}              (publik)
 *   POST /api/v1/digital/products/{slug}/buy          (login)
 *   GET  /api/v1/digital/library                      (login)
 *   GET  /api/v1/digital/orders/{id}/download-url     (login) -> link sementara 10 menit
 */
class DigitalController extends ApiController
{
    public function __construct(private readonly DigitalService $digital) {}

    public function index(Request $request): JsonResponse
    {
        if (! Rinova::lineEnabled('digital')) {
            return $this->fail('Rinova Digital belum dibuka.', 404);
        }

        $category = (string) $request->query('category', '');
        $q = trim((string) $request->query('q', ''));
        $paginator = DigitalProduct::active()
            ->when(array_key_exists($category, DigitalProduct::CATEGORIES), fn($w) => $w->where('category', $category))
            ->when($q !== '', fn($w) => $w->where('title', 'like', '%' . $q . '%'))
            ->latest('id')->paginate(12)->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn($p) => DigitalPresenter::product($p))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'categories'   => DigitalProduct::CATEGORIES,
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $product = DigitalProduct::active()->where('slug', $slug)->first();
        if (! Rinova::lineEnabled('digital') || $product === null) {
            return $this->fail('Produk tidak ditemukan.', 404);
        }

        $owned = $product->ownedBy($request->user('sanctum'));

        return $this->ok(DigitalPresenter::product($product, true) + ['owned_order_id' => $owned?->id]);
    }

    public function buy(Request $request, string $slug): JsonResponse
    {
        $product = DigitalProduct::where('slug', $slug)->first();
        if ($product === null) {
            return $this->fail('Produk tidak ditemukan.', 404);
        }

        try {
            [$order, $payment] = $this->digital->buy($request->user(), $product);
        } catch (RuntimeException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok([
            'order'   => DigitalPresenter::order($order->fresh('product')),
            'payment' => $payment ? PaymentPresenter::make($payment) : null,
        ], $payment ? 'Silakan scan QRIS untuk membayar.' : 'Produk sudah ada di koleksimu.');
    }

    public function library(Request $request): JsonResponse
    {
        $orders = DigitalOrder::ownedBy($request->user()->id)->where('status', 'paid')->with('product')->latest('id')->get();

        return $this->ok($orders->map(fn($o) => DigitalPresenter::order($o))->values());
    }

    public function downloadUrl(Request $request, int $order): JsonResponse
    {
        $model = DigitalOrder::ownedBy($request->user()->id)->with('product')->find($order);
        if ($model === null || $model->status !== 'paid') {
            return $this->fail('Order tidak ditemukan atau belum lunas.', 404);
        }

        return $this->ok(['url' => $this->digital->signedUrl($model), 'expires_in' => DigitalService::LINK_MINUTES * 60]);
    }
}