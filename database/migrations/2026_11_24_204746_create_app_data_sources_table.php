<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_data_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->nullable()->constrained('applications')->cascadeOnDelete(); // NULL = global
            $table->string('key', 64);
            $table->string('name', 120);
            $table->string('kind', 16);                       // internal_api | static
            $table->string('endpoint');                       // harus diawali /api/v1/
            $table->string('method', 6)->default('GET');
            $table->json('params_schema')->nullable();
            $table->boolean('requires_auth')->default(true);
            $table->unsignedInteger('cache_ttl')->nullable();
            $table->string('status', 16)->default('active');
            $table->timestamps();

            $table->unique(['application_id', 'key'], 'app_data_sources_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_data_sources');
    }
};
