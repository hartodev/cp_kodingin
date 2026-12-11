<?php

namespace App\Support;

use Illuminate\Database\QueryException;

/**
 * Menjalankan ulang proses bila gagal karena nilai unik bentrok
 * (misalnya dua checkout bersamaan mendapat nomor invoice yang sama).
 * Panggil DI LUAR DB::transaction, agar setiap percobaan memakai transaksi baru.
 */
final class UniqueRetry
{
    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public static function run(callable $callback, int $attempts = 5): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $callback();
            } catch (QueryException $e) {
                if ($attempt >= $attempts || ! self::isUniqueViolation($e)) {
                    throw $e;
                }

                usleep(random_int(20_000, 80_000));
            }
        }
    }

    public static function isUniqueViolation(QueryException $e): bool
    {
        $sqlState   = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        // MySQL/MariaDB 1062, PostgreSQL 23505, SQLite 19 (UNIQUE constraint failed)
        return $sqlState === '23505'
            || ($sqlState === '23000' && in_array($driverCode, [1062, 19, 2067], true));
    }
}