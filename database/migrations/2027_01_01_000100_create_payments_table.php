<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul pembayaran pusat RINOVA (W4.1). Dipakai semua lini (Academy, Pay, Tech, Digital, Market).
 * Nominal disimpan dalam rupiah bulat (bigint). Waktu disimpan UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                 // PAY/20270101/00001
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('line', 20)->default('academy')->index(); // academy, pay, tech, digital, market
            $table->string('purpose', 40)->index();                 // course_order, ppob, invoice, test, ...
            $table->nullableMorphs('payable');                      // Order, Invoice, ... (pemilik pembayaran)
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('amount');                   // rupiah
            $table->unsignedBigInteger('fee')->default(0);
            $table->string('method', 20)->default('qris');
            $table->string('provider', 20)->default('midtrans');
            $table->string('provider_order_id', 64)->unique();      // order_id di Midtrans
            $table->string('provider_ref', 100)->nullable();        // transaction_id Midtrans
            $table->string('status', 20)->default('pending')->index(); // pending, paid, expired, failed, cancelled, refunded
            $table->text('qr_string')->nullable();
            $table->string('qr_url', 500)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->json('meta')->nullable();                       // item, data tambahan (tanpa rahasia)
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('type', 30);                            // created, charge_failed, notify, check, status, admin
            $table->string('status', 20)->nullable();              // status pembayaran setelah kejadian
            $table->string('provider_status', 30)->nullable();     // transaction_status dari Midtrans
            $table->string('ip', 45)->nullable();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
    }
};