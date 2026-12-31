<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Tech (W6.1): konsultasi (lead) dan penawaran (QUO).
 *   lead      : new -> contacted -> quoted -> won / lost
 *   penawaran : draft -> sent -> accepted / rejected  (lewat valid_until = kedaluwarsa)
 * Nominal rupiah bulat. Pajak dalam persen (0 atau 11 untuk PPN).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_leads', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                 // LEAD/2027/01/0001
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 191)->index();
            $table->string('whatsapp', 30)->nullable();
            $table->string('company', 120)->nullable();
            $table->string('service', 30);                          // web | mobile | web_mobile | system | other
            $table->string('budget', 30)->nullable();
            $table->string('timeline', 30)->nullable();
            $table->text('description');
            $table->string('status', 20)->default('new')->index();
            $table->text('admin_note')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('tech_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                 // QUO/2027/01/0001
            $table->string('public_token', 64)->unique();           // link untuk klien
            $table->foreignId('tech_lead_id')->nullable()->constrained('tech_leads')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // klien (setelah setuju)
            $table->string('title', 191);
            $table->string('client_name', 120);
            $table->string('client_email', 191)->index();
            $table->string('client_company', 120)->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedTinyInteger('tax_percent')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedTinyInteger('dp_percent')->default(50);
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('response_note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tech_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tech_quotation_id')->constrained('tech_quotations')->cascadeOnDelete();
            $table->string('description', 255);
            $table->unsignedInteger('qty')->default(1);
            $table->string('unit', 30)->nullable();
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('amount')->default(0);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tech_quotation_items');
        Schema::dropIfExists('tech_quotations');
        Schema::dropIfExists('tech_leads');
    }
};