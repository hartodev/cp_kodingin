<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletMutation;
use App\Models\WalletTopup;
use App\Models\WalletWithdrawal;
use App\Services\Wallet\WalletException;
use App\Services\Wallet\WalletService;
use App\Services\Wallet\WalletWithdrawalService;
use Illuminate\Http\Request;

/** Admin saldo member (W10.1). Lihat: keuangan.lihat. Ubah: keuangan.kelola. */
class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly WalletWithdrawalService $withdrawals,
    ) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $items = Wallet::query()->with('user:id,name,email')
            ->when($q !== '', fn($w) => $w->whereHas('user', fn($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($request->query('filter') === 'frozen', fn($w) => $w->where('status', 'frozen'))
            ->when($request->query('filter') === 'negative', fn($w) => $w->where('balance', '<', 0))
            ->orderByDesc('balance')->paginate(25)->withQueryString();

        $summary = [
            'total'     => (int) Wallet::sum('balance'),
            'held'      => (int) Wallet::sum('held'),
            'wallets'   => Wallet::where('balance', '>', 0)->count(),
            'topup_30'  => (int) WalletTopup::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->sum('amount'),
            'negative'  => Wallet::where('balance', '<', 0)->count(),
        ];

        return view('admin.wallet.index', [
            'items' => $items, 'q' => $q, 'summary' => $summary,
            'settings' => [
                'topup_min' => WalletService::topupMin(), 'topup_max' => WalletService::topupMax(),
                'withdraw_min' => WalletService::withdrawMin(), 'withdraw_enabled' => WalletService::withdrawEnabled(),
            ],
        ]);
    }

    public function show(User $user)
    {
        $wallet = $this->wallets->wallet($user);

        return view('admin.wallet.show', [
            'member'      => $user,
            'wallet'      => $wallet,
            'mutations'   => WalletMutation::where('user_id', $user->id)->with('creator:id,name')->latest('id')->paginate(30),
            'topups'      => WalletTopup::where('user_id', $user->id)->latest('id')->limit(10)->get(),
            'withdrawals' => WalletWithdrawal::where('user_id', $user->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function adjust(Request $request, User $user)
    {
        $data = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount'    => ['required', 'integer', 'min:1', 'max:100000000'],
            'note'      => ['required', 'string', 'min:5', 'max:200'],
        ], ['note.required' => 'Tulis alasan penyesuaian (tercatat di audit log).']);

        try {
            $method = $data['direction'];
            $this->wallets->{$method}($user, (int) $data['amount'], 'adjust', 'Penyesuaian admin: ' . $data['note'], null, null, $request->user());
        } catch (WalletException $e) {
            return back()->with('error', $e->getMessage());
        }

        \App\Models\ActivityLog::record('wallet.adjust', ucfirst($data['direction']) . ' saldo ' . $user->email, $user, ['amount' => (int) $data['amount'], 'note' => $data['note']], $request->user());

        return back()->with('success', 'Saldo ' . $user->name . ' disesuaikan.');
    }

    public function freeze(Request $request, User $user)
    {
        $data = $request->validate(['frozen' => ['required', 'boolean'], 'reason' => ['nullable', 'string', 'max:200', 'required_if:frozen,1']],
            ['reason.required_if' => 'Tulis alasan pembekuan.']);
        $this->wallets->freeze($user, (bool) $data['frozen'], $data['reason'] ?? null, $request->user());

        return back()->with('success', $data['frozen'] ? 'Saldo dibekukan.' : 'Saldo diaktifkan kembali.');
    }

    public function withdrawals(Request $request)
    {
        $status = (string) $request->query('status', 'open');
        $items = WalletWithdrawal::query()->with(['user:id,name,email', 'processor:id,name'])
            ->when($status === 'open', fn($q) => $q->whereIn('status', WalletWithdrawal::OPEN))
            ->when(array_key_exists($status, WalletWithdrawal::STATUSES), fn($q) => $q->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        $summary = [
            'open_amount' => (int) WalletWithdrawal::whereIn('status', WalletWithdrawal::OPEN)->sum('amount'),
            'open_count'  => WalletWithdrawal::whereIn('status', WalletWithdrawal::OPEN)->count(),
            'paid_month'  => (int) WalletWithdrawal::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->sum('amount'),
        ];

        return view('admin.wallet.withdrawals', compact('items', 'status', 'summary'));
    }

    public function process(Request $request, WalletWithdrawal $withdrawal)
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
        } catch (WalletException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penarikan ' . $withdrawal->number . ': ' . strtolower($withdrawal->fresh()->statusLabel()) . '.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'topup_min'        => ['required', 'integer', 'min:10000', 'max:10000000'],
            'topup_max'        => ['required', 'integer', 'gte:topup_min', 'max:10000000'],
            'withdraw_min'     => ['required', 'integer', 'min:10000', 'max:100000000'],
            'withdraw_enabled' => ['nullable', 'boolean'],
        ]);
        Setting::set(WalletService::SETTING_TOPUP_MIN, (string) $data['topup_min']);
        Setting::set(WalletService::SETTING_TOPUP_MAX, (string) $data['topup_max']);
        Setting::set(WalletService::SETTING_WITHDRAW_MIN, (string) $data['withdraw_min']);
        Setting::set(WalletService::SETTING_WITHDRAW_ENABLED, $request->boolean('withdraw_enabled') ? '1' : '0');

        return back()->with('success', 'Pengaturan saldo disimpan.');
    }
}