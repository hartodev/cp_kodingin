<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Services\Market\MarketService;
use App\Support\MarketPresenter;
use App\Support\PaymentPresenter;
use App\Support\Rinova;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Rinova Market API (W8.1).
 *   GET  /api/v1/market/products?category=&q=     (publik)
 *   GET  /api/v1/market/products/{slug}           (publik)
 *   POST /api/v1/market/products/{slug}/buy       (login)
 *   GET  /api/v1/market/purchases                 (login)
 *   GET  /api/v1/market/orders/{id}/download-url  (login)
 */
class MarketController extends ApiController
{
    public function __construct(private readonly MarketService $market) {}

    public function index(Request $request): JsonResponse
    {
        if (! Rinova::lineEnabled('market')) {
            return $this->fail('Rinova Market belum dibuka.', 404);
        }

        $category = (string) $request->query('category', '');
        $q = trim((string) $request->query('q', ''));
        $paginator = MarketProduct::listed()->with('seller:id,store_name,slug')
            ->when(array_key_exists($category, MarketProduct::CATEGORIES), fn($w) => $w->where('category', $category))
            ->when($q !== '', fn($w) => $w->where('title', 'like', '%' . $q . '%'))
            ->latest('id')->paginate(12)->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn($p) => MarketPresenter::product($p))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'categories'   => MarketProduct::CATEGORIES,
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $product = MarketProduct::with('seller')->where('slug', $slug)->first();
        if (! Rinova::lineEnabled('market') || $product === null || ! $product->isListed()) {
            return $this->fail('Produk tidak ditemukan.', 404);
        }

        return $this->ok(MarketPresenter::product($product, true) + ['owned_order_id' => $product->ownedBy($request->user('sanctum'))?->id]);
    }

    public function buy(Request $request, string $slug): JsonResponse
    {
        $product = MarketProduct::with('seller')->where('slug', $slug)->first();
        if ($product === null) {
            return $this->fail('Produk tidak ditemukan.', 404);
        }

        try {
            [$order, $payment] = $this->market->buy($request->user(), $product);
        } catch (RuntimeException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok([
            'order'   => MarketPresenter::order($order->fresh('product')),
            'payment' => $payment ? PaymentPresenter::make($payment) : null,
        ], $payment ? 'Silakan scan QRIS untuk membayar.' : 'Produk sudah kamu miliki.');
    }

    public function purchases(Request $request): JsonResponse
    {
        $orders = MarketOrder::ownedBy($request->user()->id)->where('status', 'paid')->with('product.seller')->latest('id')->get();

        return $this->ok($orders->map(fn($o) => MarketPresenter::order($o))->values());
    }

    public function downloadUrl(Request $request, int $order): JsonResponse
    {
        $model = MarketOrder::ownedBy($request->user()->id)->find($order);
        if ($model === null || $model->status !== 'paid') {
            return $this->fail('Order tidak ditemukan atau belum lunas.', 404);
        }

        return $this->ok(['url' => $this->market->signedUrl($model), 'expires_in' => MarketService::LINK_MINUTES * 60]);
    }
}