<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saldo RINOVA (W10.1).
 *   wallets            satu baris per user: balance (total), held (ditahan untuk penarikan), status
 *   wallet_mutations   riwayat, hanya ditambah. credit/debit mengubah balance, hold/release mengubah held.
 *                      idempotency_key unik: kredit dari pembayaran yang sama tidak bisa masuk dua kali.
 *   wallet_topups      isi saldo lewat QRIS (purpose "wallet_topup")
 *   wallet_withdrawals penarikan saldo ke rekening, diproses manual admin keuangan
 * Saldo yang bisa dipakai = balance - held.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->bigInteger('balance')->default(0);
            $table->unsignedBigInteger('held')->default(0);
            $table->string('status', 10)->default('active')->index(); // active | frozen
            $table->string('frozen_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 10);                  // credit | debit | hold | release
            $table->string('kind', 30)->index();         // topup, topup_refund, ppob, ppob_refund, commission, withdraw, adjust
            $table->unsignedBigInteger('amount');
            $table->bigInteger('balance_after');
            $table->unsignedBigInteger('held_after');
            $table->string('description', 255);
            $table->nullableMorphs('source');
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'id']);
        });

        Schema::create('wallet_topups', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();     // TOP/2027/01/0001
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending')->index(); // pending | paid | expired | failed | cancelled | refunded
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });

        Schema::create('wallet_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();     // WDS/2027/01/0001
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 60);
            $table->string('bank_account_no', 40);
            $table->string('bank_account_name', 120);
            $table->string('status', 20)->default('requested')->index(); // requested | approved | paid | rejected | cancelled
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
        Schema::dropIfExists('wallet_withdrawals');
        Schema::dropIfExists('wallet_topups');
        Schema::dropIfExists('wallet_mutations');
        Schema::dropIfExists('wallets');
    }
};