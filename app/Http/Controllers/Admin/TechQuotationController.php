<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TechQuotation;
use App\Services\Tech\TechService;
use Illuminate\Http\Request;
use RuntimeException;

/** Rinova Tech (W6.1): penawaran. Izin tech.kelola. */
class TechQuotationController extends Controller
{
    public function __construct(private readonly TechService $tech) {}

    public function index(Request $request)
    {
        $filters = [
            'q'      => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
        ];

        $quotations = TechQuotation::query()->with('lead:id,number')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn($w) => $w->where('number', 'like', $term)->orWhere('title', 'like', $term)
                    ->orWhere('client_name', 'like', $term)->orWhere('client_email', 'like', $term));
            })
            ->when(array_key_exists($filters['status'], TechQuotation::STATUSES) && $filters['status'] !== 'expired',
                fn($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.tech.quotations.index', compact('quotations', 'filters'));
    }

    public function create()
    {
        return view('admin.tech.quotations.form', ['q' => new TechQuotation([
            'dp_percent' => 50, 'tax_percent' => 0, 'discount' => 0,
            'valid_until' => now()->addDays(14), 'terms' => TechService::DEFAULT_TERMS,
        ]), 'items' => [['description' => '', 'qty' => 1, 'unit' => 'paket', 'unit_price' => 0]]]);
    }

    public function store(Request $request)
    {
        $quotation = $this->tech->saveQuotation(new TechQuotation(), $this->validated($request), $request->user());

        return redirect()->route('admin.tech.quotations.show', $quotation)->with('success', 'Penawaran ' . $quotation->number . ' disimpan sebagai draft.');
    }

    public function show(TechQuotation $quotation)
    {
        $quotation->load(['items', 'lead', 'user', 'creator']);

        return view('admin.tech.quotations.show', ['q' => $quotation]);
    }

    public function edit(TechQuotation $quotation)
    {
        if (! $quotation->isEditable()) {
            return redirect()->route('admin.tech.quotations.show', $quotation)->with('error', 'Penawaran ini sudah selesai dan tidak bisa diubah.');
        }

        $items = $quotation->items->map(fn($i) => $i->only(['description', 'qty', 'unit', 'unit_price']))->all();

        return view('admin.tech.quotations.form', ['q' => $quotation, 'items' => $items ?: [['description' => '', 'qty' => 1, 'unit' => 'paket', 'unit_price' => 0]]]);
    }

    public function update(Request $request, TechQuotation $quotation)
    {
        try {
            $this->tech->saveQuotation($quotation, $this->validated($request), $request->user(), $quotation->lead);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.tech.quotations.show', $quotation)->with('success', 'Penawaran ' . $quotation->number . ' diperbarui.');
    }

    public function send(Request $request, TechQuotation $quotation)
    {
        try {
            $this->tech->send($quotation, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penawaran ditandai terkirim. Bagikan link ke klien lewat WhatsApp / email.');
    }

    public function destroy(TechQuotation $quotation)
    {
        if ($quotation->status !== 'draft') {
            return back()->with('error', 'Hanya draft yang bisa dihapus.');
        }

        $number = $quotation->number;
        $quotation->delete();

        return redirect()->route('admin.tech.quotations.index')->with('success', 'Draft ' . $number . ' dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'              => ['required', 'string', 'max:191'],
            'client_name'        => ['required', 'string', 'max:120'],
            'client_email'       => ['required', 'email', 'max:191'],
            'client_company'     => ['nullable', 'string', 'max:120'],
            'valid_until'        => ['nullable', 'date'],
            'dp_percent'         => ['required', 'integer', 'between:0,100'],
            'discount'           => ['nullable', 'integer', 'min:0'],
            'tax_percent'        => ['required', 'integer', 'between:0,100'],
            'notes'              => ['nullable', 'string', 'max:5000'],
            'terms'              => ['nullable', 'string', 'max:5000'],
            'items'              => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.qty'        => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.unit'       => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
        ], [
            'items.required' => 'Tambahkan minimal satu item.',
        ]);

        if (collect($data['items'])->filter(fn($i) => trim((string) ($i['description'] ?? '')) !== '')->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'Isi minimal satu item dengan deskripsi.']);
        }

        return $data;
    }
}