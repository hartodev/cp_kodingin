<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PpobTransaction;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobService;
use Illuminate\Http\Request;

/** Rinova Pay (W5.2): transaksi PPOB semua pengguna. Izin pay.kelola. */
class PpobTransactionController extends Controller
{
    public function __construct(private readonly PpobService $ppob) {}

    public function index(Request $request)
    {
        $filters = [
            'q'      => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'refund' => (string) $request->query('refund', ''),
        ];

        $transactions = PpobTransaction::query()->with('user:id,name,email')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn($w) => $w->where('number', 'like', $term)->orWhere('ref_id', 'like', $term)
                    ->orWhere('customer_no', 'like', $term)->orWhere('buyer_sku_code', 'like', $term)
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->when(array_key_exists($filters['status'], PpobTransaction::STATUS_LABELS), fn($q) => $q->where('status', $filters['status']))
            ->when(in_array($filters['refund'], ['needed', 'done'], true), fn($q) => $q->where('refund_status', $filters['refund']))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $since = now()->subDays(30);
        $summary = [
            'success_total' => (int) PpobTransaction::where('status', PpobTransaction::SUCCESS)->where('completed_at', '>=', $since)->sum('sell_price'),
            'success_margin'=> (int) PpobTransaction::where('status', PpobTransaction::SUCCESS)->where('completed_at', '>=', $since)
                ->selectRaw('COALESCE(SUM(sell_price - COALESCE(provider_price, base_price)), 0) as m')->value('m'),
            'success_count' => PpobTransaction::where('status', PpobTransaction::SUCCESS)->where('completed_at', '>=', $since)->count(),
            'processing'    => PpobTransaction::whereIn('status', [PpobTransaction::PAID, PpobTransaction::PROCESSING])->count(),
            'refund_needed' => PpobTransaction::where('refund_status', 'needed')->count(),
        ];

        $webhookUrl = route('api.v1.ppob.digiflazz.webhook');

        return view('admin.ppob.transactions', compact('transactions', 'filters', 'summary', 'webhookUrl'));
    }

    public function show(PpobTransaction $transaction)
    {
        $transaction->load(['user', 'refundedBy']);
        $payments = $transaction->payments()->get();

        return view('admin.ppob.transaction', ['tx' => $transaction, 'payments' => $payments]);
    }

    public function check(PpobTransaction $transaction)
    {
        if (! in_array($transaction->status, [PpobTransaction::PAID, PpobTransaction::PROCESSING], true)) {
            return back()->with('error', 'Hanya transaksi yang sudah dibayar dan belum selesai yang bisa dicek.');
        }

        $after = $this->ppob->process($transaction->id);

        return back()->with('success', 'Status sekarang: ' . $after->statusLabel() . ($after->message ? ' (' . $after->message . ')' : '') . '.');
    }

    public function refund(Request $request, PpobTransaction $transaction)
    {
        $data = $request->validate(['refund_note' => 'required|string|max:250'], [
            'refund_note.required' => 'Tulis cara pengembalian dana (misalnya transfer ke rekening / e-wallet pengguna).',
        ]);

        try {
            $this->ppob->markRefunded($transaction, $request->user(), $data['refund_note']);
        } catch (PpobException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Refund ' . $transaction->number . ' ditandai selesai. Pengguna diberi notifikasi.');
    }
}