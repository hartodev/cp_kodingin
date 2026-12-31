<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PpobProduct;
use App\Models\PpobTransaction;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobService;
use App\Support\PpobPresenter;
use App\Support\Rinova;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rinova Pay untuk member (W5.2).
 *   GET  /dashboard/pay?category=&brand=      pilih produk
 *   POST /dashboard/pay                        {sku, customer_no} -> halaman QRIS
 *   GET  /dashboard/pay/transactions           riwayat
 *   GET  /dashboard/pay/transactions/{tx}      detail (+ polling status)
 */
class PpobController extends Controller
{
    public function __construct(private readonly PpobService $ppob) {}

    /** GET /pay (publik): ke halaman beli; tamu diarahkan login oleh middleware dashboard. */
    public function home()
    {
        $this->lineOpen();

        return redirect()->route('user.pay.index');
    }

    public function index(Request $request)
    {
        $this->lineOpen();

        $catalog = PpobPresenter::catalog();
        $category = (string) $request->query('category', $catalog[0]['category'] ?? '');
        $brands = collect($catalog)->firstWhere('category', $category)['brands'] ?? [];
        // Jangan pakai nama variabel $brand: dipakai layout untuk identitas situs (View composer).
        $provider = (string) $request->query('brand', count($brands) === 1 ? $brands[0]['brand'] : '');

        $products = $provider === '' ? collect() : PpobProduct::sellable()
            ->where('category', $category)->where('brand', $provider)
            ->orderBy('sell_price')->get();

        $unavailable = $this->ppob->unavailableReason();
        $recent = PpobTransaction::ownedBy(auth()->id())->latest('id')->limit(5)->get();

        return view('user.pay.index', compact('catalog', 'category', 'brands', 'provider', 'products', 'unavailable', 'recent'));
    }

    public function store(Request $request)
    {
        $this->lineOpen();

        $data = $request->validate([
            'sku'         => 'required|string|max:60',
            'customer_no' => 'required|string|max:40',
        ], [
            'sku.required'         => 'Pilih produk dulu.',
            'customer_no.required' => 'Nomor tujuan wajib diisi.',
        ]);

        $product = PpobProduct::where('buyer_sku_code', $data['sku'])->first();
        if ($product === null) {
            return back()->withInput()->with('error', 'Produk tidak ditemukan.');
        }

        try {
            [$tx, $payment] = $this->ppob->order($request->user(), $product, $data['customer_no']);
        } catch (PpobException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('user.payments.show', $payment)
            ->with('success', 'Scan QRIS untuk membayar ' . $tx->product_name . ' ke ' . $tx->customer_no . '.');
    }

    public function transactions()
    {
        $transactions = PpobTransaction::ownedBy(auth()->id())->latest('id')->paginate(15);

        return view('user.pay.transactions', compact('transactions'));
    }

    public function show(PpobTransaction $transaction)
    {
        $this->own($transaction);
        $transaction = $this->ppob->poll($transaction);
        $payment = $transaction->payments()->first();

        return view('user.pay.show', ['tx' => $transaction, 'payment' => $payment]);
    }

    public function status(PpobTransaction $transaction): JsonResponse
    {
        $this->own($transaction);

        return response()->json(['status' => true, 'data' => PpobPresenter::transaction($this->ppob->poll($transaction), false)]);
    }

    private function lineOpen(): void
    {
        abort_unless(Rinova::lineEnabled('pay'), 404);
    }

    private function own(PpobTransaction $tx): void
    {
        abort_if((int) $tx->user_id !== (int) auth()->id(), 404);
    }
}