<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_navigation_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('platform', 8);
            $table->string('key', 48);                        // bottom_nav, sidebar, drawer, header_menu
            $table->string('name', 120);
            $table->json('items');                            // pohon menu
            $table->string('status', 16)->default('active');
            $table->timestamps();

            $table->unique(['application_id', 'platform', 'key'], 'app_nav_menus_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_navigation_menus');
    }
};
