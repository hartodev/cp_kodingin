<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Pay (W5.2): transaksi PPOB pengguna.
 * Alur: pending_payment -> (QRIS lunas) paid -> processing (dikirim ke Digiflazz) -> success / failed
 *       pending_payment -> cancelled (QR kedaluwarsa / batal)
 * failed setelah dibayar -> refund_status "needed" sampai admin menandai "done".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppob_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                    // PPOB/20270101/00001
            $table->string('ref_id', 40)->unique();                    // ref_id ke Digiflazz
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ppob_product_id')->nullable()->constrained('ppob_products')->nullOnDelete();
            $table->string('buyer_sku_code', 60);
            $table->string('product_name', 191);
            $table->string('category', 60);
            $table->string('brand', 60);
            $table->string('customer_no', 40);
            $table->unsignedBigInteger('base_price');                  // modal saat dipesan (batas max_price)
            $table->unsignedBigInteger('sell_price');                  // dibayar pengguna
            $table->string('status', 20)->default('pending_payment')->index();
            $table->string('provider_status', 20)->nullable();         // Pending | Sukses | Gagal
            $table->string('rc', 10)->nullable();
            $table->string('sn', 255)->nullable();                     // serial number / token PLN
            $table->string('message', 255)->nullable();
            $table->unsignedBigInteger('provider_price')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('refund_status', 10)->nullable()->index(); // needed | done
            $table->string('refund_note', 255)->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppob_transactions');
    }
};