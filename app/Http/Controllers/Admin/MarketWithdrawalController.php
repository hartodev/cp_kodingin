<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketWithdrawal;
use App\Models\Setting;
use App\Services\Market\WithdrawalService;
use Illuminate\Http\Request;
use RuntimeException;

/** Penarikan saldo seller (W8.2). Lihat: keuangan.lihat, proses: keuangan.kelola. */
class MarketWithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawals) {}

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'open');
        $items = MarketWithdrawal::query()->with(['seller.user:id,name,email', 'processor:id,name'])
            ->when($status === 'open', fn($q) => $q->whereIn('status', MarketWithdrawal::OPEN))
            ->when(array_key_exists($status, MarketWithdrawal::STATUSES), fn($q) => $q->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        $summary = [
            'open_amount' => (int) MarketWithdrawal::whereIn('status', MarketWithdrawal::OPEN)->sum('amount'),
            'open_count'  => MarketWithdrawal::whereIn('status', MarketWithdrawal::OPEN)->count(),
            'paid_month'  => (int) MarketWithdrawal::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->sum('amount'),
        ];
        $minimum = WithdrawalService::minimum();

        return view('admin.market.withdrawals', compact('items', 'status', 'summary', 'minimum'));
    }

    public function process(Request $request, MarketWithdrawal $withdrawal)
    {
        $data = $request->validate([
            'action'       => ['required', 'in:approve,paid,reject'],
            'transfer_ref' => ['nullable', 'string', 'max:120', 'required_if:action,paid'],
            'admin_note'   => ['nullable', 'string', 'max:255', 'required_if:action,reject'],
        ], [
            'transfer_ref.required_if' => 'Isi nomor referensi / bukti transfer.',
            'admin_note.required_if'   => 'Tulis alasan penolakan.',
        ]);

        try {
            match ($data['action']) {
                'approve' => $this->withdrawals->approve($withdrawal, $request->user()),
                'paid'    => $this->withdrawals->markPaid($withdrawal, $request->user(), $data['transfer_ref']),
                'reject'  => $this->withdrawals->reject($withdrawal, $request->user(), $data['admin_note']),
            };
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penarikan ' . $withdrawal->number . ': ' . strtolower($withdrawal->fresh()->statusLabel()) . '.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['minimum' => ['required', 'integer', 'min:10000', 'max:100000000']]);
        Setting::set(WithdrawalService::SETTING_MIN, (string) $data['minimum']);

        return back()->with('success', 'Minimal penarikan disimpan.');
    }
}