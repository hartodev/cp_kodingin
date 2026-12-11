<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nama file ini terurut SEBELUM create_applications_table (sama-sama 204744),
 * jadi foreign key ke "applications" tidak boleh dibuat di sini.
 * Foreign key dan index dipasang oleh 2026_11_24_210959_repair_app_assets_indexes_and_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id');      // FK di migration repair
            $table->string('type', 32);                        // logo, login_logo, splash, favicon, loading, banner, icon, font, other
            $table->string('disk', 32)->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->char('checksum', 64);                      // SHA-256
            $table->unsignedBigInteger('uploaded_by')->nullable(); // FK di migration repair
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_assets');
    }
};