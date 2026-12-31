<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rinova Tech (W6.2): proyek, tahapan (milestone), catatan progres, invoice.
 *   proyek  : waiting_dp -> in_progress -> review -> completed   (cancelled kapan saja)
 *   invoice : unpaid -> paid  (cancelled; refunded bila dana QRIS dikembalikan)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_projects', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                    // PRJ/2027/01/0001
            $table->foreignId('tech_quotation_id')->nullable()->unique()->constrained('tech_quotations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // klien
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 191);
            $table->unsignedBigInteger('contract_value')->default(0);  // total penawaran
            $table->string('status', 20)->default('waiting_dp')->index();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();                         // catatan internal
            $table->timestamps();
        });

        Schema::create('tech_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tech_project_id')->constrained('tech_projects')->cascadeOnDelete();
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('pending');          // pending | in_progress | done
            $table->date('due_date')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('tech_project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tech_project_id')->constrained('tech_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->boolean('visible_to_client')->default(true);
            $table->timestamps();
        });

        Schema::create('tech_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();                    // INV/2027/01/0001
            $table->foreignId('tech_project_id')->constrained('tech_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 10)->default('other');              // dp | final | full | other
            $table->string('title', 191);
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('unpaid')->index();
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_via', 20)->nullable();                // qris | manual
            $table->string('paid_note', 255)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tech_invoices');
        Schema::dropIfExists('tech_project_updates');
        Schema::dropIfExists('tech_milestones');
        Schema::dropIfExists('tech_projects');
    }
};