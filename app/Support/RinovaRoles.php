<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Daftar resmi peran dan izin RINOVA (sumber tunggal).
 *
 * Kolom users.role tetap dipakai sebagai JENIS AKUN:
 *   'admin' -> staf back-office (peran: superadmin, admin, keuangan)
 *   'user'  -> pengguna layanan (peran: member, klien, agen, seller, instruktur)
 *
 * Sinkron ulang kapan saja (aman diulang): php artisan rinova:roles --sync
 */
final class RinovaRoles
{
    public const GUARD = 'web';

    /** @return array<string,string> nama izin => keterangan */
    public static function permissions(): array
    {
        return [
            'dashboard.lihat'    => 'Melihat dashboard admin',
            'pengguna.lihat'     => 'Melihat daftar pengguna',
            'pengguna.kelola'    => 'Mengubah dan menghapus pengguna',
            'peran.kelola'       => 'Mengatur peran dan izin staf',
            'pengaturan.kelola'  => 'Mengubah pengaturan umum situs',
            'branding.kelola'    => 'Mengubah nama, logo, dan warna aplikasi',
            'konten.kelola'      => 'Blog, banner, FAQ, testimoni, portofolio, halaman',
            'pesan.kelola'       => 'Pesan masuk dan newsletter',
            'aplikasi.kelola'    => 'Dynamic Platform (tema, navigasi, layout, publikasi)',
            'academy.kelola'     => 'Kursus, kategori, level, tag, materi',
            'academy.verifikasi' => 'Verifikasi subscribe YouTube',
            'academy.order'      => 'Melihat order kursus',
            'academy.diskusi'    => 'Moderasi diskusi dan ulasan',
            'keuangan.lihat'     => 'Melihat pembayaran dan laporan keuangan',
            'keuangan.kelola'    => 'Refund, penyesuaian saldo, persetujuan penarikan',
            'pay.kelola'         => 'Rinova Pay: produk, margin, transaksi PPOB',
            'tech.kelola'        => 'Rinova Tech: leads, penawaran, proyek, invoice',
            'digital.kelola'     => 'Rinova Digital: produk digital',
            'market.kelola'      => 'Rinova Market: seller, review produk, komisi',
            'auditlog.lihat'     => 'Melihat catatan aktivitas admin',
        ];
    }

    /**
     * @return array<string, array{label:string, staff:bool, permissions:string|array<int,string>}>
     */
    public static function roles(): array
    {
        $all = array_keys(self::permissions());

        return [
            'superadmin' => [
                'label' => 'Super Admin',
                'staff' => true,
                'permissions' => '*',
            ],
            'admin' => [
                'label' => 'Admin',
                'staff' => true,
                'permissions' => array_values(array_diff($all, ['peran.kelola', 'keuangan.kelola'])),
            ],
            'keuangan' => [
                'label' => 'Admin Keuangan',
                'staff' => true,
                'permissions' => ['dashboard.lihat', 'keuangan.lihat', 'keuangan.kelola', 'academy.order', 'auditlog.lihat'],
            ],
            'member' => ['label' => 'Member', 'staff' => false, 'permissions' => []],
            'klien' => ['label' => 'Klien Rinova Tech', 'staff' => false, 'permissions' => []],
            'agen' => ['label' => 'Agen Rinova Pay', 'staff' => false, 'permissions' => []],
            'seller' => ['label' => 'Seller Rinova Market', 'staff' => false, 'permissions' => []],
            'instruktur' => ['label' => 'Instruktur Rinova Academy', 'staff' => false, 'permissions' => []],
        ];
    }

    /** @return array<int,string> */
    public static function staffRoles(): array
    {
        return array_keys(array_filter(self::roles(), fn (array $r) => $r['staff']));
    }

    public static function label(string $role): string
    {
        return self::roles()[$role]['label'] ?? ucfirst($role);
    }

    /** Buat atau perbarui semua izin dan peran. Aman diulang. */
    public static function sync(): array
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (array_keys(self::permissions()) as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        $all = array_keys(self::permissions());

        foreach (self::roles() as $name => $def) {
            $role = Role::findOrCreate($name, self::GUARD);
            $role->syncPermissions($def['permissions'] === '*' ? $all : $def['permissions']);
        }

        $registrar->forgetCachedPermissions();

        return ['permissions' => count($all), 'roles' => count(self::roles())];
    }

    /**
     * Beri peran ke akun lama yang belum punya peran.
     * Akun users.role = 'admin' menjadi superadmin, users.role = 'user' menjadi member.
     */
    public static function assignExistingUsers(): array
    {
        $result = ['superadmin' => 0, 'member' => 0];

        User::withTrashed()->where('role', 'admin')->whereDoesntHave('roles')
            ->chunkById(200, function ($users) use (&$result) {
                foreach ($users as $user) {
                    $user->assignRole('superadmin');
                    $result['superadmin']++;
                }
            });

        User::withTrashed()->where('role', '!=', 'admin')->whereDoesntHave('roles')
            ->chunkById(200, function ($users) use (&$result) {
                foreach ($users as $user) {
                    $user->assignRole('member');
                    $result['member']++;
                }
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $result;
    }

    /** Peran bawaan untuk akun baru (dipanggil otomatis saat user dibuat). */
    public static function assignDefault(User $user): void
    {
        if ($user->roles()->exists()) {
            return;
        }

        if ($user->role === 'admin') {
            $hasSuper = User::role('superadmin')->exists();
            $user->assignRole($hasSuper ? 'admin' : 'superadmin');

            return;
        }

        $user->assignRole('member');
    }
}