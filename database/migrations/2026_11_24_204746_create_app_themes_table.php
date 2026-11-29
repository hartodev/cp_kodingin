<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_themes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('platform', 8);
            $table->string('key', 64);
            $table->string('name', 120);
            $table->boolean('is_default')->default(false);
            $table->string('status', 16)->default('active');
            $table->unsignedBigInteger('current_version_id')->nullable(); // FK di migration #15
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['application_id', 'platform', 'key'], 'app_themes_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_themes');
    }
};
