<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PpobProduct;
use App\Services\Ppob\DigiflazzClient;
use App\Services\Ppob\PpobCatalogSync;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Rinova Pay (W5.1): produk PPOB dan margin. Izin pay.kelola.
 */
class PpobProductController extends Controller
{
    public function __construct(private readonly DigiflazzClient $client) {}

    public function index(Request $request)
    {
        $filters = [
            'q'        => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
            'brand'    => (string) $request->query('brand', ''),
            'status'   => (string) $request->query('status', ''),
        ];

        $query = $this->filtered($filters);
        $products = (clone $query)->orderBy('category')->orderBy('brand')->orderBy('base_price')->paginate(50)->withQueryString();

        $categories = PpobProduct::query()->select('category')->distinct()->orderBy('category')->pluck('category');
        $brands = PpobProduct::query()
            ->when($filters['category'] !== '', fn($q) => $q->where('category', $filters['category']))
            ->select('brand')->distinct()->orderBy('brand')->pluck('brand');

        $summary = [
            'total'    => PpobProduct::count(),
            'sellable' => PpobProduct::sellable()->count(),
            'inactive' => PpobProduct::where('is_active', false)->count(),
            'missing'  => PpobProduct::whereNotNull('missing_at')->count(),
            'last'     => PpobCatalogSync::lastSyncAt(),
        ];

        $gateway = [
            'configured' => $this->client->configured(),
            'mode'       => $this->client->modeLabel(),
            'balance'    => $this->cachedBalance(),
        ];

        $rules = PpobPricing::rules();

        return view('admin.ppob.products', compact('products', 'filters', 'categories', 'brands', 'summary', 'gateway', 'rules'));
    }

    public function sync()
    {
        try {
            $stats = app(PpobCatalogSync::class)->run();
        } catch (PpobException $e) {
            return back()->with('error', $e->getMessage());
        }

        Cache::forget('rinova.ppob.balance');

        return back()->with('success', "Sinkron selesai: {$stats['total']} produk ({$stats['added']} baru, {$stats['missing']} hilang, {$stats['repriced']} harga berubah).");
    }

    public function update(Request $request, PpobProduct $product)
    {
        $data = $request->validate([
            'is_active'    => ['nullable', 'boolean'],
            'margin_type'  => ['nullable', Rule::in(['', 'fixed', 'percent'])],
            'margin_value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        if ($request->has('is_active')) {
            $product->is_active = $request->boolean('is_active');
        }

        if ($request->has('margin_type')) {
            $type = $data['margin_type'] ?: null;
            $value = (float) ($data['margin_value'] ?? 0);
            $product->margin_type = $type;
            $product->margin_value = $type === 'percent' ? (int) round(min($value, 50) * 100) : ($type ? (int) $value : 0);
        }

        $product->sell_price = PpobPricing::priceFor($product);
        $product->save();

        ActivityLog::record('ppob.product', 'Ubah produk PPOB ' . $product->buyer_sku_code, $product, [
            'is_active' => $product->is_active, 'margin_type' => $product->margin_type, 'margin_value' => $product->margin_value,
        ]);

        return back()->with('success', $product->product_name . ' disimpan. Harga jual ' . \App\Support\Money::format($product->sell_price) . '.');
    }

    /** Aktif / nonaktif semua produk yang cocok dengan filter sekarang. */
    public function bulk(Request $request)
    {
        $request->validate(['action' => ['required', Rule::in(['activate', 'deactivate'])]]);

        $filters = [
            'q'        => trim((string) $request->input('q', '')),
            'category' => (string) $request->input('category', ''),
            'brand'    => (string) $request->input('brand', ''),
            'status'   => (string) $request->input('status', ''),
        ];

        if (collect($filters)->filter()->isEmpty()) {
            return back()->with('error', 'Pilih filter dulu (kategori / brand / pencarian) sebelum mengubah banyak produk.');
        }

        $active = $request->input('action') === 'activate';
        $n = $this->filtered($filters)->update(['is_active' => $active]);

        ActivityLog::record('ppob.bulk', ($active ? 'Aktifkan ' : 'Nonaktifkan ') . $n . ' produk PPOB', null, $filters);

        return back()->with('success', $n . ' produk ' . ($active ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    public function margins(Request $request)
    {
        $data = $request->validate([
            'default_type'          => ['required', Rule::in(['fixed', 'percent'])],
            'default_value'         => ['required', 'numeric', 'min:0', 'max:1000000'],
            'round'                 => ['required', Rule::in(PpobPricing::ROUND_OPTIONS)],
            'categories'            => ['nullable', 'array'],
            'categories.*.type'     => ['nullable', Rule::in(['', 'fixed', 'percent'])],
            'categories.*.value'    => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $toRule = fn(string $type, $value) => [
            'type'  => $type,
            'value' => $type === 'percent' ? (int) round(min((float) $value, 50) * 100) : (int) $value,
        ];

        $categories = [];
        foreach ((array) ($data['categories'] ?? []) as $name => $rule) {
            if (! empty($rule['type'])) {
                $categories[(string) $name] = $toRule($rule['type'], $rule['value'] ?? 0);
            }
        }

        PpobPricing::save([
            'default'    => $toRule($data['default_type'], $data['default_value']),
            'round'      => (int) $data['round'],
            'categories' => $categories,
        ]);

        $changed = PpobPricing::recalculate();
        ActivityLog::record('ppob.margins', 'Ubah margin PPOB', null, PpobPricing::rules() + ['repriced' => $changed]);

        return back()->with('success', 'Margin disimpan. ' . $changed . ' harga jual diperbarui.');
    }

    private function filtered(array $filters)
    {
        return PpobProduct::query()
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn($w) => $w->where('product_name', 'like', $term)->orWhere('buyer_sku_code', 'like', $term));
            })
            ->when($filters['category'] !== '', fn($q) => $q->where('category', $filters['category']))
            ->when($filters['brand'] !== '', fn($q) => $q->where('brand', $filters['brand']))
            ->when($filters['status'] === 'sellable', fn($q) => $q->sellable())
            ->when($filters['status'] === 'inactive', fn($q) => $q->where('is_active', false))
            ->when($filters['status'] === 'missing', fn($q) => $q->whereNotNull('missing_at'))
            ->when($filters['status'] === 'trouble', fn($q) => $q->where(fn($w) => $w->where('seller_product_status', false)->orWhere('buyer_product_status', false)));
    }

    private function cachedBalance(): ?int
    {
        if (! $this->client->configured()) {
            return null;
        }

        return Cache::remember('rinova.ppob.balance', 300, function () {
            try {
                return $this->client->balance();
            } catch (PpobException) {
                return null;
            }
        });
    }
}