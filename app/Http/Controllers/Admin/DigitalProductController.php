<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigitalOrder;
use App\Models\DigitalProduct;
use App\Services\Digital\DigitalService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Rinova Digital (W7.1): produk dan order. Izin digital.kelola. */
class DigitalProductController extends Controller
{
    public function __construct(private readonly DigitalService $digital) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = DigitalProduct::query()
            ->when($q !== '', fn($w) => $w->where('title', 'like', '%' . $q . '%'))
            ->latest('id')->paginate(20)->withQueryString();

        $summary = [
            'active'  => DigitalProduct::where('status', 'active')->count(),
            'sales'   => (int) DigitalOrder::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->sum('price'),
            'orders'  => DigitalOrder::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->count(),
        ];

        return view('admin.digital.index', compact('products', 'q', 'summary'));
    }

    public function create()
    {
        return view('admin.digital.form', ['product' => new DigitalProduct(['status' => 'draft', 'category' => 'template', 'price' => 0])]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new DigitalProduct());
    }

    public function edit(DigitalProduct $product)
    {
        return view('admin.digital.form', compact('product'));
    }

    public function update(Request $request, DigitalProduct $product)
    {
        return $this->save($request, $product);
    }

    public function orders(Request $request)
    {
        $status = (string) $request->query('status', '');
        $orders = DigitalOrder::query()->with(['user:id,name,email'])
            ->when(array_key_exists($status, DigitalOrder::STATUSES), fn($w) => $w->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.digital.orders', compact('orders', 'status'));
    }

    private function save(Request $request, DigitalProduct $product)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:191'],
            'category'    => ['required', Rule::in(array_keys(DigitalProduct::CATEGORIES))],
            'summary'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'version'     => ['nullable', 'string', 'max:30'],
            'price'       => ['required', 'integer', 'min:0', 'max:100000000'],
            'status'      => ['required', Rule::in(array_keys(DigitalProduct::STATUSES))],
            'cover'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'file'        => ['nullable', 'file', 'max:102400', 'mimes:zip,rar,7z,pdf,epub,psd,ai,fig,sketch,xd,png,jpg,svg,mp4'],
        ], [
            'file.max'   => 'Ukuran file maksimal 100 MB.',
            'file.mimes' => 'Format file tidak didukung (zip, rar, 7z, pdf, epub, psd, ai, fig, png, jpg, svg, mp4).',
        ]);

        try {
            $product = $this->digital->saveProduct($product, $data, $request->file('cover'), $request->file('file'), $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.digital.products.edit', $product)->with('success', 'Produk ' . $product->title . ' disimpan.');
    }
}