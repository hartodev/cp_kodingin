<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_brandings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('platform', 8);                    // mobile | web | all
            $table->string('slot', 32);                       // logo, login_logo, splash_logo, favicon, loading_logo, supporting_image
            $table->foreignId('asset_id')->constrained('app_assets')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['application_id', 'platform', 'slot', 'sort_order'], 'app_brandings_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_brandings');
    }
};
