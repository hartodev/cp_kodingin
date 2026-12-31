<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Digital (W7.1): produk digital (template, source code, e-book, aset).
 *   File produk disimpan di disk "local" (privat, tidak bisa dibuka lewat URL).
 *   Cover di disk "public".
 *   order: pending -> paid  (cancelled bila QR kedaluwarsa)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_products', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->string('title', 191);
            $table->string('category', 60)->index();
            $table->string('summary', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('cover', 255)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 191)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('version', 30)->nullable();
            $table->unsignedBigInteger('price')->default(0);           // 0 = gratis (wajib login)
            $table->string('status', 20)->default('draft')->index();   // draft | active | inactive
            $table->unsignedInteger('sales_count')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('digital_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                    // DGT/2027/01/0001
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('digital_product_id')->nullable()->constrained('digital_products')->nullOnDelete();
            $table->string('product_title', 191);
            $table->unsignedBigInteger('price');
            $table->string('status', 20)->default('pending')->index(); // pending | paid | cancelled | refunded
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamp('last_download_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'digital_product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digital_orders');
        Schema::dropIfExists('digital_products');
    }
};