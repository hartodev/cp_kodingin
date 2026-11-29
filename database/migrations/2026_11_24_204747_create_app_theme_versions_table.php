<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_theme_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('theme_id')->constrained('app_themes')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->json('tokens');                          // { light:{...}, dark:{...} }
            $table->string('status', 16)->default('draft');
            $table->unsignedTinyInteger('draft_slot')->nullable();
            $table->string('change_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['theme_id', 'version_number'], 'app_theme_ver_number_unique');
            $table->unique(['theme_id', 'draft_slot'], 'app_theme_ver_draft_unique');
            $table->index(['theme_id', 'status'], 'app_theme_ver_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_theme_versions');
    }
};
