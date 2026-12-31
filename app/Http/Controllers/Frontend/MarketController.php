<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Services\Market\MarketService;
use App\Support\Rinova;
use Illuminate\Http\Request;

/** Rinova Market publik (W8.1). */
class MarketController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Rinova::lineEnabled('market'), 404);

        $category = (string) $request->query('category', '');
        $q = trim((string) $request->query('q', ''));

        $products = MarketProduct::listed()->with('seller:id,store_name,slug')
            ->when(array_key_exists($category, MarketProduct::CATEGORIES), fn($w) => $w->where('category', $category))
            ->when($q !== '', fn($w) => $w->where(fn($x) => $x->where('title', 'like', '%' . $q . '%')->orWhere('summary', 'like', '%' . $q . '%')))
            ->latest('id')->paginate(12)->withQueryString();

        return view('frontend.market.index', [
            'products' => $products, 'category' => $category, 'q' => $q,
            'categories' => MarketProduct::CATEGORIES, 'line' => Rinova::line('market'),
        ]);
    }

    public function show(MarketProduct $product)
    {
        abort_unless(Rinova::lineEnabled('market') && $product->isListed(), 404);

        return view('frontend.market.show', [
            'product' => $product->load('seller'),
            'owned'   => $product->ownedBy(auth()->user()),
            'line'    => Rinova::line('market'),
        ]);
    }

    /** Link unduh sementara dari API (middleware signed). */
    public function signedDownload(MarketOrder $order, MarketService $market)
    {
        return $market->download($order);
    }
}