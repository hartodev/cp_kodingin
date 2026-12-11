<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbaikan data: notifikasi lama berisi url "/checkout/{id}",
 * padahal rute sebenarnya "/dashboard/checkout/{id}".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('notifications')
            ->where('url', 'like', '/checkout/%')
            ->orderBy('id')
            ->each(function ($row) {
                DB::table('notifications')
                    ->where('id', $row->id)
                    ->update(['url' => '/dashboard' . $row->url]);
            });
    }

    public function down(): void
    {
        // Tidak perlu dikembalikan: url lama memang salah.
    }
};