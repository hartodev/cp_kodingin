<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_layout_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layout_id')->constrained('app_layouts')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->json('structure');                       // pohon komponen + responsive
            $table->string('status', 16)->default('draft');
            $table->unsignedTinyInteger('draft_slot')->nullable();
            $table->string('change_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['layout_id', 'version_number'], 'app_layout_ver_number_unique');
            $table->unique(['layout_id', 'draft_slot'], 'app_layout_ver_draft_unique');
            $table->index(['layout_id', 'status'], 'app_layout_ver_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_layout_versions');
    }
};
