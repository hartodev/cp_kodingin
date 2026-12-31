<?php

namespace App\Jobs;

use App\Services\Ppob\PpobService;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Kirim transaksi PPOB ke Digiflazz setelah pembayaran lunas.
 * Dijalankan setelah respons webhook Midtrans terkirim (dispatchAfterResponse), jadi
 * Midtrans tidak menunggu Digiflazz. Bila terlewat, scheduler rinova:ppob --process mengulang.
 */
class ProcessPpobTransaction
{
    use Dispatchable;

    public function __construct(public readonly int $transactionId) {}

    public function handle(PpobService $service): void
    {
        $service->process($this->transactionId);
    }
}