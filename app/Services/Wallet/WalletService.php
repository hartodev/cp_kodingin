<?php

namespace App\Services\Wallet;

use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletMutation;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Satu-satunya pintu untuk mengubah saldo (W10.1).
 *
 *   credit  : saldo bertambah (isi saldo, komisi, pengembalian)
 *   debit   : saldo berkurang (beli pakai saldo)
 *   hold    : saldo ditahan, belum berkurang (pengajuan penarikan)
 *   commit  : yang ditahan benar-benar keluar (penarikan ditransfer)
 *   release : yang ditahan dilepas lagi (penarikan ditolak / dibatalkan)
 *
 * Setiap operasi: transaksi DB + kunci baris wallet + satu baris wallet_mutations.
 * Dengan $key (idempotency), operasi yang sama tidak pernah tercatat dua kali.
 */
class WalletService
{
    public const SETTING_TOPUP_MIN = 'wallet_topup_min';
    public const SETTING_TOPUP_MAX = 'wallet_topup_max';
    public const SETTING_WITHDRAW_MIN = 'wallet_withdraw_min';
    public const SETTING_WITHDRAW_ENABLED = 'wallet_withdraw_enabled';

    public static function topupMin(): int
    {
        return max(10000, (int) (Setting::get(self::SETTING_TOPUP_MIN) ?? 10000));
    }

    public static function topupMax(): int
    {
        return min(10000000, max(self::topupMin(), (int) (Setting::get(self::SETTING_TOPUP_MAX) ?? 2000000)));
    }

    public static function withdrawMin(): int
    {
        return max(10000, (int) (Setting::get(self::SETTING_WITHDRAW_MIN) ?? 50000));
    }

    public static function withdrawEnabled(): bool
    {
        return (string) (Setting::get(self::SETTING_WITHDRAW_ENABLED) ?? '1') === '1';
    }

    /** Wallet milik user (dibuat bila belum ada). */
    public function wallet(User|int $user): Wallet
    {
        $userId = $user instanceof User ? (int) $user->id : (int) $user;
        $this->ensure($userId);

        return Wallet::where('user_id', $userId)->firstOrFail();
    }

    public function credit(User|int $user, int $amount, string $kind, string $description, ?Model $source = null, ?string $key = null, ?User $by = null): WalletMutation
    {
        return $this->mutate($user, 'credit', $amount, $kind, $description, $source, $key, $by);
    }

    public function debit(User|int $user, int $amount, string $kind, string $description, ?Model $source = null, ?string $key = null, ?User $by = null, bool $allowNegative = false): WalletMutation
    {
        return $this->mutate($user, 'debit', $amount, $kind, $description, $source, $key, $by, $allowNegative);
    }

    public function hold(User|int $user, int $amount, string $kind, string $description, ?Model $source = null, ?string $key = null, ?User $by = null): WalletMutation
    {
        return $this->mutate($user, 'hold', $amount, $kind, $description, $source, $key, $by);
    }

    public function release(User|int $user, int $amount, string $kind, string $description, ?Model $source = null, ?string $key = null, ?User $by = null): WalletMutation
    {
        return $this->mutate($user, 'release', $amount, $kind, $description, $source, $key, $by);
    }

    /** Dana yang ditahan keluar: held turun dan balance turun sebesar $amount. */
    public function commit(User|int $user, int $amount, string $kind, string $description, ?Model $source = null, ?string $key = null, ?User $by = null): WalletMutation
    {
        return $this->mutate($user, 'commit', $amount, $kind, $description, $source, $key, $by);
    }

    public function freeze(User $user, bool $frozen, ?string $reason, User $admin): Wallet
    {
        return DB::transaction(function () use ($user, $frozen, $reason, $admin) {
            $wallet = $this->lock((int) $user->id);
            $wallet->forceFill(['status' => $frozen ? 'frozen' : 'active', 'frozen_reason' => $frozen ? Str::limit((string) $reason, 250, '') : null])->save();
            \App\Models\ActivityLog::record('wallet.' . ($frozen ? 'freeze' : 'unfreeze'), ($frozen ? 'Bekukan' : 'Aktifkan') . ' saldo ' . $user->email, $wallet, ['reason' => $reason], $admin);

            return $wallet;
        });
    }

    private function mutate(User|int $user, string $op, int $amount, string $kind, string $description, ?Model $source, ?string $key, ?User $by, bool $allowNegative = false): WalletMutation
    {
        if ($amount <= 0) {
            throw new WalletException('Nominal harus lebih dari nol.');
        }
        if (! array_key_exists($kind, WalletMutation::KINDS)) {
            throw new WalletException('Jenis mutasi tidak dikenal: ' . $kind);
        }
        $userId = $user instanceof User ? (int) $user->id : (int) $user;

        return DB::transaction(function () use ($userId, $op, $amount, $kind, $description, $source, $key, $by, $allowNegative) {
            $wallet = $this->lock($userId);

            if ($key !== null && ($done = WalletMutation::where('idempotency_key', $key)->first())) {
                return $done;
            }

            $balance = (int) $wallet->balance;
            $held = (int) $wallet->held;
            $available = $balance - $held;

            if (in_array($op, ['debit', 'hold'], true) && $wallet->isFrozen() && ! $allowNegative) {
                throw new WalletException('Saldo sedang dibekukan' . ($wallet->frozen_reason ? ': ' . $wallet->frozen_reason : '.') );
            }

            switch ($op) {
                case 'credit':
                    $balance += $amount;
                    $type = 'credit';
                    break;
                case 'debit':
                    if (! $allowNegative && $amount > $available) {
                        throw new WalletException('Saldo tidak cukup. Saldo tersedia ' . Money::format(max(0, $available)) . '.');
                    }
                    $balance -= $amount;
                    $type = 'debit';
                    break;
                case 'hold':
                    if ($amount > $available) {
                        throw new WalletException('Saldo tidak cukup. Saldo tersedia ' . Money::format(max(0, $available)) . '.');
                    }
                    $held += $amount;
                    $type = 'hold';
                    break;
                case 'release':
                    if ($amount > $held) {
                        throw new WalletException('Dana yang ditahan tidak cukup untuk dilepas.');
                    }
                    $held -= $amount;
                    $type = 'release';
                    break;
                case 'commit':
                    if ($amount > $held) {
                        throw new WalletException('Dana yang ditahan tidak cukup.');
                    }
                    $held -= $amount;
                    $balance -= $amount;
                    $type = 'debit';
                    break;
                default:
                    throw new WalletException('Operasi saldo tidak dikenal.');
            }

            $wallet->forceFill(['balance' => $balance, 'held' => $held])->save();

            return WalletMutation::create([
                'wallet_id'       => $wallet->id,
                'user_id'         => $userId,
                'type'            => $type,
                'kind'            => $kind,
                'amount'          => $amount,
                'balance_after'   => $balance,
                'held_after'      => $held,
                'description'     => Str::limit($description, 250, ''),
                'source_type'     => $source?->getMorphClass(),
                'source_id'       => $source?->getKey(),
                'idempotency_key' => $key,
                'created_by'      => $by?->id,
                'created_at'      => now(),
            ]);
        });
    }

    private function ensure(int $userId): void
    {
        Wallet::query()->insertOrIgnore([
            'user_id' => $userId, 'balance' => 0, 'held' => 0, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function lock(int $userId): Wallet
    {
        $this->ensure($userId);

        return Wallet::where('user_id', $userId)->lockForUpdate()->firstOrFail();
    }
}