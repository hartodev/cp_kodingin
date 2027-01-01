<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\WalletMutation;
use App\Models\WalletTopup;
use App\Models\WalletWithdrawal;
use App\Services\Wallet\TopupService;
use App\Services\Wallet\WalletException;
use App\Services\Wallet\WalletService;
use App\Services\Wallet\WalletWithdrawalService;
use Illuminate\Http\Request;

/** Saldo member (W10.1): lihat saldo, isi saldo QRIS, tarik saldo. */
class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly TopupService $topups,
        private readonly WalletWithdrawalService $withdrawals,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $wallet = $this->wallets->wallet($user);

        return view('user.wallet.index', [
            'wallet'      => $wallet,
            'mutations'   => WalletMutation::where('user_id', $user->id)->latest('id')->paginate(20),
            'topups'      => WalletTopup::ownedBy($user->id)->latest('id')->limit(5)->get(),
            'withdrawals' => WalletWithdrawal::where('user_id', $user->id)->latest('id')->limit(5)->get(),
            'limits'      => [
                'topup_min' => WalletService::topupMin(), 'topup_max' => WalletService::topupMax(),
                'withdraw_min' => WalletService::withdrawMin(), 'withdraw_enabled' => WalletService::withdrawEnabled(),
            ],
        ]);
    }

    public function topup(Request $request)
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1']]);

        try {
            [, $payment] = $this->topups->start($request->user(), (int) $data['amount']);
        } catch (WalletException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('user.payments.show', $payment)->with('success', 'Scan QRIS untuk mengisi saldo.');
    }

    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'amount'            => ['required', 'integer', 'min:1'],
            'bank_name'         => ['required', 'string', 'max:60'],
            'bank_account_no'   => ['required', 'string', 'max:40', 'regex:/^[0-9 .-]{5,40}$/'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ], ['bank_account_no.regex' => 'Nomor rekening hanya angka.']);

        try {
            $wd = $this->withdrawals->request($request->user(), (int) $data['amount'], $data);
        } catch (WalletException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penarikan ' . $wd->number . ' diajukan. Admin keuangan akan memproses dalam 1-2 hari kerja.');
    }

    public function cancelWithdrawal(Request $request, WalletWithdrawal $withdrawal)
    {
        abort_if((int) $withdrawal->user_id !== (int) $request->user()->id, 404);

        try {
            $this->withdrawals->cancel($withdrawal, $request->user());
        } catch (WalletException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penarikan dibatalkan, saldo kembali tersedia.');
    }
}