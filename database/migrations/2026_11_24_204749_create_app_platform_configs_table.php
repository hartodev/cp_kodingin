<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_platform_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('platform', 8);                       // mobile | web
            $table->foreignId('template_id')->nullable()->constrained('app_templates')->nullOnDelete();
            $table->foreignId('theme_id')->nullable()->constrained('app_themes')->nullOnDelete();
            $table->foreignId('active_publication_id')->nullable()
                ->constrained('app_config_publications')->nullOnDelete();
            $table->boolean('has_unpublished_changes')->default(false);
            $table->timestamps();

            $table->unique(['application_id', 'platform'], 'app_platform_configs_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_platform_configs');
    }
};
