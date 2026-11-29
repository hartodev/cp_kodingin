
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_assets', function (Blueprint $table) {
            $table->foreign('application_id', 'app_assets_application_id_foreign')
                ->references('id')
                ->on('applications')
                ->cascadeOnDelete();

            $table->foreign('uploaded_by', 'app_assets_uploaded_by_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(
                ['application_id', 'type'],
                'app_assets_app_type_idx'
            );

            $table->index(
                ['application_id', 'checksum'],
                'app_assets_app_checksum_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('app_assets', function (Blueprint $table) {
            $table->dropForeign('app_assets_application_id_foreign');
            $table->dropForeign('app_assets_uploaded_by_foreign');

            $table->dropIndex('app_assets_app_type_idx');
            $table->dropIndex('app_assets_app_checksum_idx');
        });
    }
};
