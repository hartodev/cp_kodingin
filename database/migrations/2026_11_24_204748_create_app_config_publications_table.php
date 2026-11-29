<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_config_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('platform', 8);
            $table->unsignedInteger('version_number');
            $table->string('action', 16)->default('publish');   // publish | rollback
            $table->foreignId('source_publication_id')->nullable()
                ->constrained('app_config_publications')->nullOnDelete();
            $table->foreignId('template_version_id')->nullable()
                ->constrained('app_template_versions')->nullOnDelete();
            $table->foreignId('theme_version_id')->nullable()
                ->constrained('app_theme_versions')->nullOnDelete();
            $table->json('layout_version_ids');                  // {"home": 12, "dashboard": 7}
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->json('snapshot');
            $table->char('snapshot_hash', 64);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->string('change_note')->nullable();
            $table->timestamp('created_at')->useCurrent();       // immutable: tanpa updated_at

            $table->unique(['application_id', 'platform', 'version_number'], 'app_publications_version_unique');
            $table->index(['application_id', 'platform', 'published_at'], 'app_publications_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_config_publications');
    }
};
