<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->nullable()->constrained('applications')->cascadeOnDelete(); // NULL = template sistem
            $table->string('key', 64);
            $table->string('name', 120);
            $table->string('platform', 8);
            $table->text('description')->nullable();
            $table->foreignId('preview_asset_id')->nullable()->constrained('app_assets')->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->string('status', 16)->default('active');
            $table->unsignedBigInteger('current_version_id')->nullable(); // FK di migration #15
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['application_id', 'platform', 'key'], 'app_templates_unique');
            $table->index(['platform', 'status'], 'app_templates_platform_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_templates');
    }
};
