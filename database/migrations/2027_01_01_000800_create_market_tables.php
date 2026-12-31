<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Market (W8.1): marketplace aplikasi multi-seller.
 *   seller  : pending -> approved / rejected; approved -> suspended
 *   produk  : draft -> review -> approved / rejected; archived (ditarik seller)
 *   order   : pending -> paid (cancelled / refunded)
 *   ledger  : saldo seller (credit dari penjualan, debit dari refund / penarikan W8.2)
 * File produk di disk "local" (privat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_sellers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('store_name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('bank_name', 60)->nullable();
            $table->string('bank_account_no', 40)->nullable();
            $table->string('bank_account_name', 120)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('admin_note', 255)->nullable();
            $table->unsignedTinyInteger('commission_percent')->nullable();   // null = ikut pengaturan umum
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('market_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_seller_id')->constrained('market_sellers')->cascadeOnDelete();
            $table->string('slug', 191)->unique();
            $table->string('title', 191);
            $table->string('category', 30)->index();
            $table->string('summary', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('demo_url', 255)->nullable();
            $table->string('cover', 255)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 191)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('version', 30)->nullable();
            $table->unsignedBigInteger('price');
            $table->string('status', 20)->default('draft')->index();
            $table->string('review_note', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('sales_count')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamps();
        });

        Schema::create('market_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                         // MKT/2027/01/0001
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // pembeli
            $table->foreignId('market_seller_id')->nullable()->constrained('market_sellers')->nullOnDelete();
            $table->foreignId('market_product_id')->nullable()->constrained('market_products')->nullOnDelete();
            $table->string('product_title', 191);
            $table->unsignedBigInteger('price');
            $table->unsignedTinyInteger('commission_percent');
            $table->unsignedBigInteger('commission_amount');
            $table->unsignedBigInteger('seller_amount');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamp('last_download_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'market_product_id', 'status']);
        });

        Schema::create('market_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_seller_id')->constrained('market_sellers')->cascadeOnDelete();
            $table->string('type', 10);                                    // credit | debit
            $table->unsignedBigInteger('amount');
            $table->nullableMorphs('source');                              // MarketOrder, MarketWithdrawal (W8.2)
            $table->string('description', 255);
            $table->timestamp('available_at')->nullable();                 // dana bisa ditarik setelah masa tahan
            $table->timestamp('created_at')->useCurrent();

            $table->index(['market_seller_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_ledger');
        Schema::dropIfExists('market_orders');
        Schema::dropIfExists('market_products');
        Schema::dropIfExists('market_sellers');
    }
};