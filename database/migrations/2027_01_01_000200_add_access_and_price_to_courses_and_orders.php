<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * W4.2 - kursus berbayar.
 *   courses.access_method : free | youtube | qris | both   (cara mendapat akses)
 *   courses.price         : harga QRIS dalam rupiah bulat (dipakai bila qris / both)
 *   orders.payment_method : free | youtube | qris          (satu order satu metode)
 *   orders.total          : total yang harus dibayar (QRIS), rupiah
 *   order_items.price     : harga kursus saat dipesan
 * Data lama: require_youtube_subscribe=1 -> youtube, 0 -> free. Order lama -> youtube.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('access_method', 10)->default('youtube')->after('require_youtube_subscribe');
            $table->unsignedBigInteger('price')->default(0)->after('access_method');
        });

        DB::table('courses')->where('require_youtube_subscribe', false)->update(['access_method' => 'free']);
        DB::table('courses')->where('require_youtube_subscribe', true)->update(['access_method' => 'youtube']);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 10)->default('youtube')->after('status');
            $table->unsignedBigInteger('total')->default(0)->after('payment_method');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->default(0)->after('course_title');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn(Blueprint $table) => $table->dropColumn('price'));
        Schema::table('orders', fn(Blueprint $table) => $table->dropColumn(['payment_method', 'total']));
        Schema::table('courses', fn(Blueprint $table) => $table->dropColumn(['access_method', 'price']));
    }
};