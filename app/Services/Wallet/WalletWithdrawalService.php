<?php

namespace App\Services\Wallet;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\User;
use App\Models\WalletWithdrawal;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penarikan saldo ke rekening (W10.1):
 *   ajukan          -> hold   (saldo tersedia berkurang, tidak bisa dipakai belanja)
 *   sudah ditransfer -> commit (saldo benar-benar keluar)
 *   tolak / batal   -> release (saldo tersedia kembali)
 */
class WalletWithdrawalService
{
    public function __construct(private readonly WalletService $wallets) {}

    public function request(User $user, int $amount, array $bank): WalletWithdrawal
    {
        if (! WalletService::withdrawEnabled()) {
            throw new WalletException('Penarikan saldo sedang ditutup.');
        }
        if ($amount < WalletService::withdrawMin()) {
            throw new WalletException('Minimal penarikan ' . Money::format(WalletService::withdrawMin()) . '.');
        }
        foreach (['bank_name', 'bank_account_no', 'bank_account_name'] as $f) {
            if (trim((string) ($bank[$f] ?? '')) === '') {
                throw new WalletException('Lengkapi data rekening tujuan.');
            }
        }

        return DB::transaction(function () use ($user, $amount, $bank) {
            $this->wallets->wallet($user); // pastikan ada
            \App\Models\Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            if (WalletWithdrawal::where('user_id', $user->id)->whereIn('status', WalletWithdrawal::OPEN)->exists()) {
                throw new WalletException('Masih ada penarikan yang sedang diproses.');
            }

            $wd = WalletWithdrawal::create([
                'number'            => DocumentNumber::next('WDS'),
                'user_id'           => $user->id,
                'amount'            => $amount,
                'bank_name'         => Str::limit(trim($bank['bank_name']), 60, ''),
                'bank_account_no'   => Str::limit(preg_replace('/[^0-9]/', '', $bank['bank_account_no']) ?: trim($bank['bank_account_no']), 40, ''),
                'bank_account_name' => Str::limit(trim($bank['bank_account_name']), 120, ''),
                'status'            => 'requested',
            ]);

            $this->wallets->hold($user, $amount, 'withdraw', 'Penarikan ' . $wd->number . ' (ditahan)', $wd, 'wd-hold:' . $wd->id, $user);
            ActivityLog::record('wallet.withdraw.request', 'Pengajuan penarikan saldo ' . $wd->number, $wd, ['amount' => $amount], $user);

            return $wd;
        });
    }

    public function cancel(WalletWithdrawal $wd, User $user): void
    {
        $this->close($wd, 'cancelled', null, $user, ['requested']);
    }

    public function approve(WalletWithdrawal $wd, User $admin): void
    {
        DB::transaction(function () use ($wd, $admin) {
            $locked = WalletWithdrawal::query()->whereKey($wd->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'requested') {
                throw new WalletException('Penarikan ini sudah diproses.');
            }
            $locked->forceFill(['status' => 'approved', 'approved_at' => now(), 'processed_by' => $admin->id])->save();
            $this->notify($locked, 'Penarikan Disetujui', 'Penarikan ' . $locked->number . ' (' . Money::format($locked->amount) . ') disetujui dan segera ditransfer.');
            ActivityLog::record('wallet.withdraw.approve', 'Setujui penarikan saldo ' . $locked->number, $locked, [], $admin);
        });
    }

    public function markPaid(WalletWithdrawal $wd, User $admin, string $reference): void
    {
        DB::transaction(function () use ($wd, $admin, $reference) {
            $locked = WalletWithdrawal::query()->whereKey($wd->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw new WalletException('Penarikan ini tidak menunggu transfer.');
            }
            $locked->forceFill([
                'status' => 'paid', 'paid_at' => now(), 'approved_at' => $locked->approved_at ?? now(),
                'transfer_ref' => Str::limit(trim($reference), 120, ''), 'processed_by' => $admin->id,
            ])->save();
            $this->wallets->commit($locked->user_id, (int) $locked->amount, 'withdraw', 'Penarikan ' . $locked->number . ' ditransfer', $locked, 'wd-commit:' . $locked->id, $admin);
            $this->notify($locked, 'Dana Ditransfer', Money::format($locked->amount) . ' sudah ditransfer ke ' . $locked->bank_name . ' ' . $locked->bank_account_no . '. Ref: ' . $locked->transfer_ref);
            ActivityLog::record('wallet.withdraw.paid', 'Transfer penarikan saldo ' . $locked->number, $locked, ['ref' => $locked->transfer_ref], $admin);
        });
    }

    public function reject(WalletWithdrawal $wd, User $admin, string $note): void
    {
        $this->close($wd, 'rejected', $note, $admin, ['requested', 'approved']);
    }

    private function close(WalletWithdrawal $wd, string $status, ?string $note, User $actor, array $from): void
    {
        DB::transaction(function () use ($wd, $status, $note, $actor, $from) {
            $locked = WalletWithdrawal::query()->whereKey($wd->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $from, true)) {
                throw new WalletException('Penarikan ini sudah tidak bisa ' . ($status === 'cancelled' ? 'dibatalkan' : 'ditolak') . '.');
            }
            $locked->forceFill(['status' => $status, 'admin_note' => $note ? Str::limit($note, 255, '') : null, 'processed_by' => $actor->id])->save();
            $this->wallets->release($locked->user_id, (int) $locked->amount, 'withdraw', ($status === 'cancelled' ? 'Batal penarikan ' : 'Penarikan ditolak ') . $locked->number, $locked, 'wd-release:' . $locked->id, $actor);

            if ($status === 'rejected') {
                $this->notify($locked, 'Penarikan Ditolak', 'Penarikan ' . $locked->number . ' ditolak: ' . $note . '. Saldo dikembalikan.');
            }
            ActivityLog::record('wallet.withdraw.' . $status, ucfirst($status) . ' penarikan saldo ' . $locked->number, $locked, ['note' => $note], $actor);
        });
    }

    private function notify(WalletWithdrawal $wd, string $title, string $message): void
    {
        Notification::create(['user_id' => $wd->user_id, 'title' => $title, 'message' => $message, 'url' => '/dashboard/saldo']);
    }
}