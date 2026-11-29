<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name', 120);
            $table->string('mobile_name', 120)->nullable();
            $table->string('web_name', 120)->nullable();
            $table->string('short_name', 40)->nullable();
            $table->string('tagline', 160)->nullable();
            $table->text('description')->nullable();
            $table->string('app_version', 20)->default('1.0.0');
            $table->unsignedBigInteger('icon_asset_id')->nullable(); // FK ditambahkan di migration #15
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
