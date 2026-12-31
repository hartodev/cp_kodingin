<?php

use App\Support\RinovaRoles;
use Illuminate\Database\Migrations\Migration;

/**
 * W0.3 - isi peran dan izin RINOVA, lalu beri peran ke akun lama:
 *   users.role = 'admin' -> superadmin
 *   lainnya             -> member
 * Kolom users.role TIDAK diubah, jadi login lama dan aplikasi Flutter tetap jalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        RinovaRoles::sync();
        RinovaRoles::assignExistingUsers();
    }

    public function down(): void
    {
        // Tidak menghapus apa pun. Tabel peran dihapus oleh migration create_permission_tables.
    }
};