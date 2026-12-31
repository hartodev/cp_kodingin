<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DigitalProduct;
use App\Support\Rinova;
use Illuminate\Http\Request;

/** Rinova Digital publik (W7.1): katalog dan detail produk. */
class DigitalController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Rinova::lineEnabled('digital'), 404);

        $category = (string) $request->query('category', '');
        $q = trim((string) $request->query('q', ''));

        $products = DigitalProduct::active()
            ->when(array_key_exists($category, DigitalProduct::CATEGORIES), fn($w) => $w->where('category', $category))
            ->when($q !== '', fn($w) => $w->where(fn($x) => $x->where('title', 'like', '%' . $q . '%')->orWhere('summary', 'like', '%' . $q . '%')))
            ->latest('id')->paginate(12)->withQueryString();

        return view('frontend.digital.index', [
            'products'   => $products,
            'category'   => $category,
            'q'          => $q,
            'categories' => DigitalProduct::CATEGORIES,
            'line'       => Rinova::line('digital'),
        ]);
    }

    public function show(DigitalProduct $product)
    {
        abort_unless(Rinova::lineEnabled('digital') && $product->status === 'active', 404);

        return view('frontend.digital.show', [
            'product' => $product,
            'owned'   => $product->ownedBy(auth()->user()),
            'line'    => Rinova::line('digital'),
        ]);
    }
}