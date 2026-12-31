<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Models\Setting;
use App\Services\Market\MarketService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Rinova Market (W8.1): seller, review produk, order, pengaturan komisi. Izin market.kelola. */
class MarketController extends Controller
{
    public function __construct(private readonly MarketService $market) {}

    public function sellers(Request $request)
    {
        $status = (string) $request->query('status', '');
        $sellers = MarketSeller::query()->with('user:id,name,email')->withCount('products')
            ->when(array_key_exists($status, MarketSeller::STATUSES), fn($w) => $w->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        $settings = ['commission' => MarketService::commissionPercent(), 'hold' => MarketService::holdDays()];
        $counts = MarketSeller::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $reviewCount = MarketProduct::where('status', 'review')->count();

        return view('admin.market.sellers', compact('sellers', 'status', 'settings', 'counts', 'reviewCount'));
    }

    public function seller(MarketSeller $seller)
    {
        $seller->load(['user', 'products']);
        $ledger = $seller->ledger()->limit(30)->get();

        return view('admin.market.seller', compact('seller', 'ledger'));
    }

    public function reviewSeller(Request $request, MarketSeller $seller)
    {
        $data = $request->validate([
            'action'             => ['required', Rule::in(['approve', 'reject', 'suspend'])],
            'admin_note'         => ['nullable', 'string', 'max:255', 'required_if:action,reject,suspend'],
            'commission_percent' => ['nullable', 'integer', 'between:0,100'],
        ], ['admin_note.required_if' => 'Tulis alasan penolakan / pembekuan.']);

        $this->market->reviewSeller($seller, $data['action'], $request->user(), $data['admin_note'] ?? null,
            isset($data['commission_percent']) && $data['commission_percent'] !== '' ? (int) $data['commission_percent'] : null);

        return back()->with('success', 'Toko ' . $seller->store_name . ' sekarang ' . strtolower($seller->fresh()->statusLabel()) . '.');
    }

    public function products(Request $request)
    {
        $status = (string) $request->query('status', 'review');
        $products = MarketProduct::query()->with('seller:id,store_name,slug')
            ->when(array_key_exists($status, MarketProduct::STATUSES), fn($w) => $w->where('status', $status))
            ->latest('updated_at')->paginate(20)->withQueryString();

        return view('admin.market.products', compact('products', 'status'));
    }

    public function product(MarketProduct $product)
    {
        return view('admin.market.product', ['product' => $product->load('seller.user')]);
    }

    public function reviewProduct(Request $request, MarketProduct $product)
    {
        $data = $request->validate([
            'decision'    => ['required', Rule::in(['approve', 'reject'])],
            'review_note' => ['nullable', 'string', 'max:255', 'required_if:decision,reject'],
        ], ['review_note.required_if' => 'Tulis alasan penolakan untuk seller.']);

        try {
            $this->market->reviewProduct($product, $data['decision'] === 'approve', $request->user(), $data['review_note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.market.products.index')->with('success', $product->title . ($data['decision'] === 'approve' ? ' ditayangkan.' : ' ditolak.'));
    }

    /** Unduh file untuk diperiksa admin sebelum disetujui. */
    public function productFile(MarketProduct $product)
    {
        abort_unless($product->file_path && \Illuminate\Support\Facades\Storage::disk(MarketService::FILE_DISK)->exists($product->file_path), 404);

        return \Illuminate\Support\Facades\Storage::disk(MarketService::FILE_DISK)->download($product->file_path, $product->file_name);
    }

    public function orders(Request $request)
    {
        $status = (string) $request->query('status', '');
        $orders = MarketOrder::query()->with(['user:id,name,email', 'seller:id,store_name'])
            ->when(array_key_exists($status, MarketOrder::STATUSES), fn($w) => $w->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        $since = now()->subDays(30);
        $summary = [
            'gmv'        => (int) MarketOrder::where('status', 'paid')->where('paid_at', '>=', $since)->sum('price'),
            'commission' => (int) MarketOrder::where('status', 'paid')->where('paid_at', '>=', $since)->sum('commission_amount'),
            'count'      => MarketOrder::where('status', 'paid')->where('paid_at', '>=', $since)->count(),
        ];

        return view('admin.market.orders', compact('orders', 'status', 'summary'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'commission' => ['required', 'integer', 'between:0,100'],
            'hold'       => ['required', 'integer', 'between:0,60'],
        ]);

        Setting::set(MarketService::SETTING_COMMISSION, (string) $data['commission']);
        Setting::set(MarketService::SETTING_HOLD_DAYS, (string) $data['hold']);

        return back()->with('success', 'Komisi ' . $data['commission'] . '% dan masa tahan saldo ' . $data['hold'] . ' hari disimpan (berlaku untuk order baru).');
    }
}