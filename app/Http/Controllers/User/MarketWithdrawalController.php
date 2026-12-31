<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MarketSeller;
use App\Models\MarketWithdrawal;
use App\Services\Market\WithdrawalService;
use Illuminate\Http\Request;
use RuntimeException;

/** Seller mengajukan / membatalkan penarikan saldo (W8.2). */
class MarketWithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawals) {}

    public function store(Request $request)
    {
        $seller = MarketSeller::where('user_id', $request->user()->id)->firstOrFail();
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1']]);

        try {
            $wd = $this->withdrawals->request($seller, (int) $data['amount'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penarikan ' . $wd->number . ' diajukan. Admin keuangan akan memproses dalam 1-2 hari kerja.');
    }

    public function cancel(Request $request, MarketWithdrawal $withdrawal)
    {
        $seller = MarketSeller::where('user_id', $request->user()->id)->firstOrFail();
        abort_if((int) $withdrawal->market_seller_id !== (int) $seller->id, 404);

        try {
            $this->withdrawals->cancel($withdrawal, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penarikan dibatalkan, saldo dikembalikan.');
    }
}