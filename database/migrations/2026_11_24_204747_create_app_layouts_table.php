<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_layouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('platform', 8);
            $table->string('page_key', 64);                  // home, dashboard, login, profile, ...
            $table->string('name', 120);
            $table->string('status', 16)->default('active');
            $table->unsignedBigInteger('current_version_id')->nullable(); // FK di migration #15
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['application_id', 'platform', 'page_key'], 'app_layouts_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_layouts');
    }
};
