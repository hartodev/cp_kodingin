<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_component_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();              // stat_card, chart_widget, data_table, ...
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('category', 32);                   // layout, display, input, navigation
            $table->json('platforms');                        // ["mobile","web"]
            $table->json('properties_schema');                // JSON Schema
            $table->json('default_config');
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->boolean('is_container')->default(false);
            $table->string('status', 16)->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_component_definitions');
    }
};
