<?php

namespace App\Services\Ppob;

use App\Models\ActivityLog;
use App\Models\PpobProduct;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sinkron daftar harga prabayar Digiflazz ke tabel ppob_products.
 * - Produk baru: ditambah (aktif, kecuali kategori ada di daftar nonaktif bawaan = tidak ada).
 * - Produk lama: modal, status, stok diperbarui. Sakelar admin dan margin khusus TIDAK diubah.
 * - Produk yang hilang dari daftar: ditandai missing_at (tidak dijual), tidak dihapus.
 * Digiflazz membatasi frekuensi cek daftar harga, jadi ada jeda minimum antar sinkron.
 */
class PpobCatalogSync
{
    public const MIN_INTERVAL = 300; // detik

    public const LAST_KEY = 'rinova.ppob.last_sync';

    public function __construct(private readonly DigiflazzClient $client) {}

    /** @return array{added:int, updated:int, missing:int, restored:int, total:int, repriced:int} */
    public function run(bool $force = false): array
    {
        $last = Cache::get(self::LAST_KEY);
        if (! $force && $last && now()->timestamp - (int) $last < self::MIN_INTERVAL) {
            $wait = self::MIN_INTERVAL - (now()->timestamp - (int) $last);
            throw new PpobException('Sinkron baru saja dilakukan. Coba lagi ' . max(1, (int) ceil($wait / 60)) . ' menit lagi.');
        }

        $rows = $this->client->priceList('prepaid');
        Cache::put(self::LAST_KEY, now()->timestamp, 3600);

        if ($rows === []) {
            throw new PpobException('Daftar harga Digiflazz kosong. Sinkron dibatalkan agar produk tidak hilang.');
        }

        $now = now();
        $stats = ['added' => 0, 'updated' => 0, 'missing' => 0, 'restored' => 0, 'total' => 0, 'repriced' => 0];
        $seen = [];

        DB::transaction(function () use ($rows, $now, &$stats, &$seen) {
            foreach ($rows as $row) {
                $sku = trim((string) ($row['buyer_sku_code'] ?? ''));
                if ($sku === '' || isset($seen[$sku])) {
                    continue;
                }
                $seen[$sku] = true;

                $data = [
                    'type'                  => 'prepaid',
                    'product_name'          => mb_substr(trim((string) ($row['product_name'] ?? $sku)), 0, 191),
                    'category'              => mb_substr(trim((string) ($row['category'] ?? 'Lainnya')) ?: 'Lainnya', 0, 60),
                    'brand'                 => mb_substr(trim((string) ($row['brand'] ?? '-')) ?: '-', 0, 60),
                    'product_type'          => mb_substr(trim((string) ($row['type'] ?? '')), 0, 60) ?: null,
                    'seller_name'           => mb_substr(trim((string) ($row['seller_name'] ?? '')), 0, 120) ?: null,
                    'base_price'            => max(0, (int) round((float) ($row['price'] ?? 0))),
                    'buyer_product_status'  => (bool) ($row['buyer_product_status'] ?? true),
                    'seller_product_status' => (bool) ($row['seller_product_status'] ?? true),
                    'unlimited_stock'       => (bool) ($row['unlimited_stock'] ?? true),
                    'stock'                 => isset($row['stock']) ? max(0, (int) $row['stock']) : null,
                    'multi'                 => (bool) ($row['multi'] ?? true),
                    'start_cut_off'         => mb_substr((string) ($row['start_cut_off'] ?? ''), 0, 8) ?: null,
                    'end_cut_off'           => mb_substr((string) ($row['end_cut_off'] ?? ''), 0, 8) ?: null,
                    'desc'                  => trim((string) ($row['desc'] ?? '')) ?: null,
                    'synced_at'             => $now,
                ];

                $product = PpobProduct::where('buyer_sku_code', $sku)->first();
                if ($product === null) {
                    PpobProduct::create($data + ['buyer_sku_code' => $sku, 'is_active' => true]);
                    $stats['added']++;
                } else {
                    if ($product->missing_at !== null) {
                        $stats['restored']++;
                    }
                    $product->fill($data + ['missing_at' => null])->save();
                    $stats['updated']++;
                }
            }

            $stats['missing'] = PpobProduct::where('type', 'prepaid')
                ->whereNull('missing_at')
                ->whereNotIn('buyer_sku_code', array_keys($seen))
                ->update(['missing_at' => $now]);
        });

        $stats['total'] = count($seen);
        $stats['repriced'] = PpobPricing::recalculate();

        ActivityLog::record('ppob.sync', 'Sinkron produk Digiflazz: ' . $stats['total'] . ' produk', null, $stats);

        return $stats;
    }

    public static function lastSyncAt(): ?\Illuminate\Support\Carbon
    {
        $ts = PpobProduct::max('synced_at');

        return $ts ? \Illuminate\Support\Carbon::parse($ts) : null;
    }
}