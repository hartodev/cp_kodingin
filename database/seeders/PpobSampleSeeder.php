<?php

namespace Database\Seeders;

use App\Models\PpobProduct;
use App\Services\Ppob\PpobPricing;
use Illuminate\Database\Seeder;

/**
 * Contoh produk PPOB untuk lokal / tutorial (tanpa kunci Digiflazz).
 * SKU berawalan "demo-" dan NONAKTIF, jadi tidak pernah terjual.
 * Saat sinkron Digiflazz berjalan, produk demo otomatis ditandai "hilang".
 *   php artisan db:seed --class=PpobSampleSeeder
 */
class PpobSampleSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['demo-tsel5', 'Telkomsel 5.000', 'Pulsa', 'TELKOMSEL', 5250],
            ['demo-tsel10', 'Telkomsel 10.000', 'Pulsa', 'TELKOMSEL', 10200],
            ['demo-isat10', 'Indosat 10.000', 'Pulsa', 'INDOSAT', 10350],
            ['demo-xl10', 'XL 10.000', 'Pulsa', 'XL', 10150],
            ['demo-tsel-data1', 'Telkomsel Data 1 GB / 7 hari', 'Data', 'TELKOMSEL', 14800],
            ['demo-pln20', 'Token PLN 20.000', 'PLN', 'PLN', 20150],
            ['demo-pln50', 'Token PLN 50.000', 'PLN', 'PLN', 50150],
            ['demo-dana20', 'DANA 20.000', 'E-Money', 'DANA', 20250],
            ['demo-ff70', 'Free Fire 70 Diamond', 'Games', 'FREE FIRE', 9400],
        ];

        foreach ($rows as $i => [$sku, $name, $category, $brand, $price]) {
            PpobProduct::updateOrCreate(['buyer_sku_code' => $sku], [
                'type'         => 'prepaid',
                'product_name' => $name,
                'category'     => $category,
                'brand'        => $brand,
                'seller_name'  => 'Contoh',
                'base_price'   => $price,
                'is_active'    => false,
                'sort'         => $i,
                'desc'         => 'Produk contoh (bukan dari Digiflazz).',
            ]);
        }

        PpobPricing::recalculate();
        $this->command?->info(count($rows) . ' produk PPOB contoh (nonaktif) disiapkan.');
    }
}