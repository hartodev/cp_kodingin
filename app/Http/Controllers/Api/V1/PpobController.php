<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PpobProduct;
use App\Models\PpobTransaction;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobService;
use App\Support\PpobPresenter;
use App\Support\Rinova;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rinova Pay API (W5.2).
 *   GET  /api/v1/ppob/catalog                        kategori + brand (publik)
 *   GET  /api/v1/ppob/products?category=&brand=      produk (publik)
 *   POST /api/v1/ppob/transactions {sku, customer_no} (login) -> transaksi + QRIS
 *   GET  /api/v1/ppob/transactions?status=           (login)
 *   GET  /api/v1/ppob/transactions/{id}              (login, polling)
 */
class PpobController extends ApiController
{
    public function __construct(private readonly PpobService $ppob) {}

    public function catalog(): JsonResponse
    {
        if (! Rinova::lineEnabled('pay')) {
            return $this->fail('Rinova Pay belum dibuka.', 404);
        }

        return $this->ok([
            'available'  => $this->ppob->unavailableReason() === null,
            'message'    => $this->ppob->unavailableReason(),
            'categories' => PpobPresenter::catalog(),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        if (! Rinova::lineEnabled('pay')) {
            return $this->fail('Rinova Pay belum dibuka.', 404);
        }

        $params = validator($request->query(), [
            'category' => ['required', 'string', 'max:60'],
            'brand'    => ['nullable', 'string', 'max:60'],
        ], ['category.required' => 'Kategori wajib dipilih.'])->validate();

        $items = PpobProduct::sellable()
            ->where('category', $params['category'])
            ->when($params['brand'] ?? null, fn($q, $b) => $q->where('brand', $b))
            ->orderBy('brand')->orderBy('sell_price')
            ->get()
            ->map(fn(PpobProduct $p) => PpobPresenter::product($p))
            ->values();

        return $this->ok($items);
    }

    public function store(Request $request): JsonResponse
    {
        if (! Rinova::lineEnabled('pay')) {
            return $this->fail('Rinova Pay belum dibuka.', 404);
        }

        $data = $request->validate([
            'sku'         => ['required', 'string', 'max:60'],
            'customer_no' => ['required', 'string', 'max:40'],
        ], [
            'sku.required'         => 'Pilih produk dulu.',
            'customer_no.required' => 'Nomor tujuan wajib diisi.',
        ]);

        $product = PpobProduct::where('buyer_sku_code', $data['sku'])->first();
        if ($product === null) {
            return $this->fail('Produk tidak ditemukan.', 404);
        }

        try {
            [$tx] = $this->ppob->order($request->user(), $product, $data['customer_no']);
        } catch (PpobException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->created(PpobPresenter::transaction($tx), 'Silakan scan QRIS untuk membayar.');
    }

    public function index(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'status'   => ['nullable', Rule::in(['all', 'waiting', 'success', 'failed'])],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();
        $status = $params['status'] ?? 'all';

        $paginator = PpobTransaction::ownedBy($request->user()->id)
            ->when($status === 'waiting', fn($q) => $q->whereIn('status', [PpobTransaction::PENDING_PAYMENT, PpobTransaction::PAID, PpobTransaction::PROCESSING]))
            ->when($status === 'success', fn($q) => $q->where('status', PpobTransaction::SUCCESS))
            ->when($status === 'failed', fn($q) => $q->whereIn('status', [PpobTransaction::FAILED, PpobTransaction::CANCELLED]))
            ->latest('id')
            ->paginate((int) ($params['per_page'] ?? 10))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn($tx) => PpobPresenter::transaction($tx, false))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ]);
    }

    public function show(Request $request, int $transaction): JsonResponse
    {
        $tx = PpobTransaction::ownedBy($request->user()->id)->find($transaction);
        if ($tx === null) {
            return $this->fail('Transaksi tidak ditemukan.', 404);
        }

        return $this->ok(PpobPresenter::transaction($this->ppob->poll($tx)));
    }
}