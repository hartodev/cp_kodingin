<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Pay (W5.1): katalog produk PPOB hasil sinkron daftar harga Digiflazz.
 *   base_price : harga modal dari Digiflazz (rupiah)
 *   sell_price : harga jual = modal + margin (dihitung ulang saat sinkron / margin diubah)
 *   is_active  : sakelar admin (produk boleh dijual atau tidak)
 *   missing_at : produk sudah tidak ada di daftar harga Digiflazz
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppob_products', function (Blueprint $table) {
            $table->id();
            $table->string('buyer_sku_code', 60)->unique();
            $table->string('type', 10)->default('prepaid');          // prepaid | pasca
            $table->string('product_name', 191);
            $table->string('category', 60)->index();
            $table->string('brand', 60)->index();
            $table->string('product_type', 60)->nullable();          // kolom "type" Digiflazz (Umum, Membership, ...)
            $table->string('seller_name', 120)->nullable();
            $table->unsignedBigInteger('base_price')->default(0);
            $table->unsignedBigInteger('sell_price')->default(0);
            $table->string('margin_type', 10)->nullable();           // null = ikut aturan kategori/umum; fixed | percent
            $table->unsignedInteger('margin_value')->default(0);     // rupiah, atau persen x100 (250 = 2,5%)
            $table->boolean('buyer_product_status')->default(true);
            $table->boolean('seller_product_status')->default(true);
            $table->boolean('unlimited_stock')->default(true);
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('multi')->default(true);
            $table->string('start_cut_off', 8)->nullable();
            $table->string('end_cut_off', 8)->nullable();
            $table->text('desc')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamp('missing_at')->nullable();
            $table->timestamps();

            $table->index(['category', 'brand', 'sell_price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppob_products');
    }
};