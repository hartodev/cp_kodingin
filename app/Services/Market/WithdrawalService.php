<?php

namespace App\Services\Market;

use App\Models\ActivityLog;
use App\Models\MarketLedger;
use App\Models\MarketSeller;
use App\Models\MarketWithdrawal;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Penarikan saldo seller (W8.2). Semua perubahan saldo lewat market_ledger:
 *   ajukan   -> debit (saldo langsung berkurang, tidak bisa dipakai dua kali)
 *   tolak / batal -> credit kembali (langsung bisa ditarik lagi)
 */
class WithdrawalService
{
    public const SETTING_MIN = 'market_min_withdraw';

    public static function minimum(): int
    {
        return max(10000, (int) (Setting::get(self::SETTING_MIN) ?? 50000));
    }

    public function request(MarketSeller $seller, int $amount, User $user): MarketWithdrawal
    {
        return DB::transaction(function () use ($seller, $amount, $user) {
            /** @var MarketSeller $locked */
            $locked = MarketSeller::query()->whereKey($seller->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isApproved()) {
                throw new RuntimeException('Toko tidak aktif, penarikan tidak bisa diajukan.');
            }
            if (! $locked->bank_name || ! $locked->bank_account_no || ! $locked->bank_account_name) {
                throw new RuntimeException('Lengkapi data rekening toko terlebih dahulu.');
            }
            if (MarketWithdrawal::where('market_seller_id', $locked->id)->whereIn('status', MarketWithdrawal::OPEN)->exists()) {
                throw new RuntimeException('Masih ada penarikan yang sedang diproses.');
            }
            if ($amount < self::minimum()) {
                throw new RuntimeException('Minimal penarikan ' . Money::format(self::minimum()) . '.');
            }
            $available = $locked->availableBalance();
            if ($amount > $available) {
                throw new RuntimeException('Saldo yang bisa ditarik hanya ' . Money::format($available) . '.');
            }

            $wd = MarketWithdrawal::create([
                'number'            => DocumentNumber::next('WD'),
                'market_seller_id'  => $locked->id,
                'amount'            => $amount,
                'bank_name'         => $locked->bank_name,
                'bank_account_no'   => $locked->bank_account_no,
                'bank_account_name' => $locked->bank_account_name,
                'status'            => 'requested',
            ]);

            $this->ledger($wd, 'debit', 'Penarikan ' . $wd->number);
            ActivityLog::record('market.withdraw.request', 'Pengajuan penarikan ' . $wd->number, $wd, ['amount' => $amount], $user);

            return $wd;
        });
    }

    public function cancel(MarketWithdrawal $wd, User $user): void
    {
        $this->close($wd, 'cancelled', null, $user, ['requested']);
    }

    public function approve(MarketWithdrawal $wd, User $admin): void
    {
        DB::transaction(function () use ($wd, $admin) {
            $locked = MarketWithdrawal::query()->whereKey($wd->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'requested') {
                throw new RuntimeException('Penarikan ini sudah diproses.');
            }
            $locked->forceFill(['status' => 'approved', 'approved_at' => now(), 'processed_by' => $admin->id])->save();
            $this->notify($locked, 'Penarikan Disetujui', 'Penarikan ' . $locked->number . ' (' . Money::format($locked->amount) . ') disetujui dan segera ditransfer.');
            ActivityLog::record('market.withdraw.approve', 'Setujui penarikan ' . $locked->number, $locked, [], $admin);
        });
    }

    public function markPaid(MarketWithdrawal $wd, User $admin, string $reference): void
    {
        DB::transaction(function () use ($wd, $admin, $reference) {
            $locked = MarketWithdrawal::query()->whereKey($wd->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['requested', 'approved'], true)) {
                throw new RuntimeException('Penarikan ini tidak menunggu transfer.');
            }
            $locked->forceFill([
                'status'       => 'paid',
                'paid_at'      => now(),
                'approved_at'  => $locked->approved_at ?? now(),
                'transfer_ref' => Str::limit(trim($reference), 120, ''),
                'processed_by' => $admin->id,
            ])->save();
            $this->notify($locked, 'Dana Ditransfer', Money::format($locked->amount) . ' sudah ditransfer ke ' . $locked->bank_name . ' ' . $locked->bank_account_no . '. Ref: ' . $locked->transfer_ref);
            ActivityLog::record('market.withdraw.paid', 'Transfer penarikan ' . $locked->number, $locked, ['ref' => $locked->transfer_ref], $admin);
        });
    }

    public function reject(MarketWithdrawal $wd, User $admin, string $note): void
    {
        $this->close($wd, 'rejected', $note, $admin, ['requested', 'approved']);
    }

    private function close(MarketWithdrawal $wd, string $status, ?string $note, User $actor, array $from): void
    {
        DB::transaction(function () use ($wd, $status, $note, $actor, $from) {
            $locked = MarketWithdrawal::query()->whereKey($wd->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $from, true)) {
                throw new RuntimeException('Penarikan ini sudah tidak bisa ' . ($status === 'cancelled' ? 'dibatalkan' : 'ditolak') . '.');
            }

            $locked->forceFill(['status' => $status, 'admin_note' => $note ? Str::limit($note, 255, '') : null, 'processed_by' => $actor->id])->save();
            $this->ledger($locked, 'credit', ($status === 'cancelled' ? 'Batal penarikan ' : 'Penarikan ditolak ') . $locked->number);

            if ($status === 'rejected') {
                $this->notify($locked, 'Penarikan Ditolak', 'Penarikan ' . $locked->number . ' ditolak: ' . $note . '. Saldo dikembalikan.');
            }
            ActivityLog::record('market.withdraw.' . $status, ucfirst($status) . ' penarikan ' . $locked->number, $locked, ['note' => $note], $actor);
        });
    }

    private function ledger(MarketWithdrawal $wd, string $type, string $description): void
    {
        MarketLedger::create([
            'market_seller_id' => $wd->market_seller_id,
            'type'             => $type,
            'amount'           => $wd->amount,
            'source_type'      => $wd->getMorphClass(),
            'source_id'        => $wd->id,
            'description'      => $description,
            'available_at'     => $type === 'credit' ? now() : null,
        ]);
    }

    private function notify(MarketWithdrawal $wd, string $title, string $message): void
    {
        $userId = $wd->seller?->user_id;
        if ($userId) {
            Notification::create(['user_id' => $userId, 'title' => $title, 'message' => $message, 'url' => '/dashboard/market/seller']);
        }
    }
}