<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Market (W8.2): penarikan saldo seller.
 *   requested -> approved -> paid      (transfer manual oleh admin keuangan)
 *   requested / approved -> rejected   (saldo dikembalikan)
 *   requested -> cancelled             (dibatalkan seller, saldo dikembalikan)
 * Saldo dipotong saat pengajuan (ledger debit), dikembalikan bila ditolak / dibatalkan (ledger credit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                         // WD/2027/01/0001
            $table->foreignId('market_seller_id')->constrained('market_sellers')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 60);
            $table->string('bank_account_no', 40);
            $table->string('bank_account_name', 120);
            $table->string('status', 20)->default('requested')->index();
            $table->string('admin_note', 255)->nullable();
            $table->string('transfer_ref', 120)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_withdrawals');
    }
};