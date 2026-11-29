<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('app_templates')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->json('supported_components');
            $table->json('layout_config');
            $table->json('theme_config');
            $table->json('navigation_config');
            $table->string('status', 16)->default('draft');
            $table->unsignedTinyInteger('draft_slot')->nullable();   // 1 = draft, NULL = bukan draft
            $table->string('change_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['template_id', 'version_number'], 'app_tpl_ver_number_unique');
            $table->unique(['template_id', 'draft_slot'], 'app_tpl_ver_draft_unique');
            $table->index(['template_id', 'status'], 'app_tpl_ver_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_template_versions');
    }
};
