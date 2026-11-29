<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->foreign('icon_asset_id')->references('id')->on('app_assets')->nullOnDelete();
        });

        Schema::table('app_templates', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('app_template_versions')->nullOnDelete();
        });

        Schema::table('app_themes', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('app_theme_versions')->nullOnDelete();
        });

        Schema::table('app_layouts', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('app_layout_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', fn(Blueprint $t) => $t->dropForeign(['icon_asset_id']));
        Schema::table('app_templates', fn(Blueprint $t) => $t->dropForeign(['current_version_id']));
        Schema::table('app_themes', fn(Blueprint $t) => $t->dropForeign(['current_version_id']));
        Schema::table('app_layouts', fn(Blueprint $t) => $t->dropForeign(['current_version_id']));
    }
};
