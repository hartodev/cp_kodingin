<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MarketLedger;
use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Services\Market\MarketService;
use App\Support\Rinova;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Toko seller (W8.1).
 *   GET  /dashboard/market/seller                 daftar / ringkasan toko
 *   POST /dashboard/market/seller                 kirim pendaftaran
 *   GET  /dashboard/market/seller/products/create | {product}/edit
 *   POST /dashboard/market/seller/products        PUT .../{product}   (submit=1 -> ajukan review)
 */
class MarketSellerController extends Controller
{
    public function __construct(private readonly MarketService $market) {}

    public function index()
    {
        abort_unless(Rinova::lineEnabled('market'), 404);

        $seller = MarketSeller::where('user_id', auth()->id())->first();
        if (! $seller || ! in_array($seller->status, ['approved', 'suspended'], true)) {
            return view('user.market.apply', compact('seller'));
        }

        $products = $seller->products()->latest('id')->get();
        $ledger = MarketLedger::where('market_seller_id', $seller->id)->latest('id')->limit(30)->get();
        $stats = [
            'balance'   => $seller->balance(),
            'available' => $seller->availableBalance(),
            'sales'     => (int) $seller->orders()->where('status', 'paid')->count(),
            'revenue'   => (int) $seller->orders()->where('status', 'paid')->sum('seller_amount'),
        ];

        $withdrawals = \App\Models\MarketWithdrawal::where('market_seller_id', $seller->id)->latest('id')->limit(10)->get();
        $minimum = \App\Services\Market\WithdrawalService::minimum();

        return view('user.market.seller', compact('seller', 'products', 'ledger', 'stats', 'withdrawals', 'minimum'));
    }

    public function apply(Request $request)
    {
        abort_unless(Rinova::lineEnabled('market'), 404);

        $data = $request->validate([
            'store_name'        => ['required', 'string', 'max:120'],
            'description'       => ['nullable', 'string', 'max:2000'],
            'phone'             => ['required', 'string', 'max:30'],
            'bank_name'         => ['required', 'string', 'max:60'],
            'bank_account_no'   => ['required', 'string', 'max:40'],
            'bank_account_name' => ['required', 'string', 'max:120'],
            'agree'             => ['accepted'],
        ], ['agree.accepted' => 'Setujui ketentuan seller terlebih dahulu.']);

        try {
            $this->market->apply($request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.market.seller')->with('success', 'Pendaftaran toko terkirim. Admin akan memverifikasi dalam 1x24 jam.');
    }

    public function create()
    {
        $seller = $this->seller();

        return view('user.market.product-form', ['seller' => $seller, 'product' => new MarketProduct(['category' => 'web_app'])]);
    }

    public function edit(MarketProduct $product)
    {
        $seller = $this->seller();
        abort_if((int) $product->market_seller_id !== (int) $seller->id, 404);

        return view('user.market.product-form', compact('seller', 'product'));
    }

    public function store(Request $request)
    {
        return $this->save($request, new MarketProduct());
    }

    public function update(Request $request, MarketProduct $product)
    {
        abort_if((int) $product->market_seller_id !== (int) $this->seller()->id, 404);

        return $this->save($request, $product);
    }

    public function archive(MarketProduct $product)
    {
        abort_if((int) $product->market_seller_id !== (int) $this->seller()->id, 404);
        $product->forceFill(['status' => 'archived'])->save();

        return back()->with('success', $product->title . ' diarsipkan (tidak tayang). Pembeli lama tetap bisa mengunduh.');
    }

    private function save(Request $request, MarketProduct $product)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:191'],
            'category'    => ['required', Rule::in(array_keys(MarketProduct::CATEGORIES))],
            'summary'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'demo_url'    => ['nullable', 'url', 'max:255'],
            'version'     => ['nullable', 'string', 'max:30'],
            'price'       => ['required', 'integer', 'min:0', 'max:100000000'],
            'cover'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'file'        => ['nullable', 'file', 'max:102400', 'mimes:zip,rar,7z'],
        ], ['file.mimes' => 'File produk harus berupa arsip zip, rar, atau 7z.', 'file.max' => 'Ukuran file maksimal 100 MB.']);

        try {
            $product = $this->market->saveProduct($this->seller(), $product, $data, $request->file('cover'), $request->file('file'), $request->boolean('submit'));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('user.market.seller')->with('success', $product->status === 'review'
            ? $product->title . ' diajukan untuk review admin.'
            : $product->title . ' disimpan sebagai ' . strtolower($product->statusLabel()) . '.');
    }

    private function seller(): MarketSeller
    {
        $seller = MarketSeller::where('user_id', auth()->id())->first();
        abort_unless($seller && $seller->isApproved(), 403, 'Toko belum aktif.');

        return $seller;
    }
}