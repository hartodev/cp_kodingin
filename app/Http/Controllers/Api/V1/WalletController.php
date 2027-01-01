<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\WalletMutation;
use App\Models\WalletTopup;
use App\Models\WalletWithdrawal;
use App\Services\Wallet\TopupService;
use App\Services\Wallet\WalletException;
use App\Services\Wallet\WalletService;
use App\Services\Wallet\WalletWithdrawalService;
use App\Support\PaymentPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API saldo untuk Flutter (W10.1). Semua endpoint butuh token. */
class WalletController extends ApiController
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly TopupService $topups,
        private readonly WalletWithdrawalService $withdrawals,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->wallets->wallet($request->user());

        return $this->ok([
            'balance'   => (int) $wallet->balance,
            'held'      => (int) $wallet->held,
            'available' => $wallet->available(),
            'status'    => $wallet->status,
            'limits'    => [
                'topup_min' => WalletService::topupMin(), 'topup_max' => WalletService::topupMax(),
                'withdraw_min' => WalletService::withdrawMin(), 'withdraw_enabled' => WalletService::withdrawEnabled(),
            ],
        ]);
    }

    public function mutations(Request $request): JsonResponse
    {
        $page = WalletMutation::where('user_id', $request->user()->id)->latest('id')->paginate(min(50, max(5, (int) $request->query('per_page', 20))));

        return $this->ok([
            'items' => collect($page->items())->map(fn(WalletMutation $m) => [
                'id' => $m->id, 'type' => $m->type, 'kind' => $m->kind, 'kind_label' => $m->kindLabel(),
                'amount' => $m->amount, 'sign' => $m->sign(), 'balance_after' => $m->balance_after,
                'description' => $m->description, 'created_at' => $m->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function topup(Request $request): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1']]);

        try {
            [$topup, $payment] = $this->topups->start($request->user(), (int) $data['amount']);
        } catch (WalletException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok(['topup' => $this->topupData($topup), 'payment' => PaymentPresenter::make($payment)], 'Silakan scan QRIS untuk mengisi saldo.');
    }

    public function topups(Request $request): JsonResponse
    {
        return $this->ok(WalletTopup::ownedBy($request->user()->id)->latest('id')->limit(30)->get()->map(fn($t) => $this->topupData($t))->values());
    }

    public function withdrawals(Request $request): JsonResponse
    {
        return $this->ok(WalletWithdrawal::where('user_id', $request->user()->id)->latest('id')->limit(30)->get()->map(fn($w) => $this->withdrawalData($w))->values());
    }

    public function withdraw(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount'            => ['required', 'integer', 'min:1'],
            'bank_name'         => ['required', 'string', 'max:60'],
            'bank_account_no'   => ['required', 'string', 'max:40', 'regex:/^[0-9 .-]{5,40}$/'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ]);

        try {
            $wd = $this->withdrawals->request($request->user(), (int) $data['amount'], $data);
        } catch (WalletException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok($this->withdrawalData($wd), 'Penarikan diajukan.');
    }

    public function cancelWithdrawal(Request $request, int $withdrawal): JsonResponse
    {
        $wd = WalletWithdrawal::where('user_id', $request->user()->id)->find($withdrawal);
        if ($wd === null) {
            return $this->fail('Penarikan tidak ditemukan.', 404);
        }

        try {
            $this->withdrawals->cancel($wd, $request->user());
        } catch (WalletException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok($this->withdrawalData($wd->fresh()), 'Penarikan dibatalkan.');
    }

    private function topupData(WalletTopup $t): array
    {
        return ['id' => $t->id, 'number' => $t->number, 'amount' => $t->amount, 'status' => $t->status, 'status_label' => $t->statusLabel(),
            'paid_at' => $t->paid_at?->toIso8601String(), 'created_at' => $t->created_at?->toIso8601String()];
    }

    private function withdrawalData(WalletWithdrawal $w): array
    {
        return ['id' => $w->id, 'number' => $w->number, 'amount' => $w->amount, 'status' => $w->status, 'status_label' => $w->statusLabel(),
            'bank_name' => $w->bank_name, 'bank_account_no' => $w->bank_account_no, 'bank_account_name' => $w->bank_account_name,
            'transfer_ref' => $w->transfer_ref, 'admin_note' => $w->admin_note, 'created_at' => $w->created_at?->toIso8601String()];
    }
}