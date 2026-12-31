<?php

namespace App\Support;

use App\Models\DigitalOrder;
use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Models\MarketWithdrawal;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PpobTransaction;
use App\Models\TechInvoice;
use App\Models\TechLead;
use App\Models\TechProject;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Ringkasan semua lini RINOVA untuk dashboard admin (W9.1). 30 hari terakhir, cache 2 menit.
 * Tiap lini dihitung terpisah: bila satu tabel bermasalah, lini lain tetap tampil.
 */
final class EcosystemStats
{
    public const CACHE_KEY = 'rinova.admin.ecosystem';
    public const TTL = 120;

    public static function data(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::TTL, fn() => self::build());
        } catch (Throwable) {
            return self::build();
        }
    }

    public static function flush(): void
    {
        rescue(fn() => Cache::forget(self::CACHE_KEY), null, false);
    }

    public static function build(): array
    {
        $since = now()->subDays(30);
        $safe = fn(callable $fn) => rescue($fn, [], false);

        return [
            'payments' => $safe(function () use ($since) {
                $paid = Payment::where('status', Payment::PAID)->where('paid_at', '>=', $since);

                return [
                    'total'   => (int) (clone $paid)->sum('amount'),
                    'count'   => (clone $paid)->count(),
                    'by_line' => (clone $paid)->selectRaw('line, SUM(amount) as total')->groupBy('line')->pluck('total', 'line')
                        ->map(fn($v) => (int) $v)->all(),
                    'pending' => Payment::pending()->count(),
                ];
            }),
            'academy' => $safe(fn() => [
                'orders'   => Order::where('created_at', '>=', $since)->count(),
                'verified' => Order::where('status', 'verified')->where('created_at', '>=', $since)->count(),
            ]),
            'pay' => $safe(fn() => [
                'success'       => PpobTransaction::where('status', 'success')->where('completed_at', '>=', $since)->count(),
                'omzet'         => (int) PpobTransaction::where('status', 'success')->where('completed_at', '>=', $since)->sum('sell_price'),
                'margin'        => (int) PpobTransaction::where('status', 'success')->where('completed_at', '>=', $since)
                    ->selectRaw('COALESCE(SUM(sell_price - COALESCE(provider_price, base_price)), 0) as m')->value('m'),
                'processing'    => PpobTransaction::whereIn('status', ['paid', 'processing'])->count(),
                'refund_needed' => PpobTransaction::where('refund_status', 'needed')->count(),
            ]),
            'tech' => $safe(fn() => [
                'new_leads'      => TechLead::where('status', 'new')->count(),
                'active'         => TechProject::whereIn('status', ['waiting_dp', 'in_progress', 'review'])->count(),
                'paid'           => (int) TechInvoice::where('status', 'paid')->where('paid_at', '>=', $since)->sum('amount'),
                'unpaid'         => (int) TechInvoice::where('status', 'unpaid')->sum('amount'),
            ]),
            'digital' => $safe(fn() => [
                'orders'  => DigitalOrder::where('status', 'paid')->where('paid_at', '>=', $since)->count(),
                'revenue' => (int) DigitalOrder::where('status', 'paid')->where('paid_at', '>=', $since)->sum('price'),
            ]),
            'market' => $safe(fn() => [
                'gmv'         => (int) MarketOrder::where('status', 'paid')->where('paid_at', '>=', $since)->sum('price'),
                'commission'  => (int) MarketOrder::where('status', 'paid')->where('paid_at', '>=', $since)->sum('commission_amount'),
                'sellers'     => MarketSeller::where('status', 'approved')->count(),
                'review'      => MarketProduct::where('status', 'review')->count() + MarketSeller::where('status', 'pending')->count(),
                'withdrawals' => (int) MarketWithdrawal::whereIn('status', MarketWithdrawal::OPEN)->sum('amount'),
            ]),
        ];
    }
}