<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DynamicPlatformData;
use Database\Seeders\RinovaAdminSeeder;
use Database\Seeders\RinovaBaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** W0.5 - seeder dasar. DatabaseTransactions: semua perubahan dibatalkan. */
class RinovaW05Test extends TestCase
{
    use DatabaseTransactions;

    public function test_base_seeder_is_repeatable(): void
    {
        $this->seed(RinovaBaseSeeder::class);
        $this->seed(RinovaBaseSeeder::class);

        $this->assertSame(8, Role::query()->count());
        $this->assertNotNull(\App\Models\Setting::get('line_academy_enabled'));
    }

    public function test_admin_seeder_skips_when_superadmin_exists(): void
    {
        $this->assertTrue(User::role('superadmin')->exists());
        $before = User::withTrashed()->count();

        $this->seed(RinovaAdminSeeder::class);

        $this->assertSame($before, User::withTrashed()->count());
    }

    public function test_export_file_matches_database(): void
    {
        $data = DynamicPlatformData::load();
        $this->assertNotNull($data, 'jalankan php artisan rinova:dp-export');

        foreach (DynamicPlatformData::TABLES as $table) {
            $this->assertSame(DB::table($table)->count(), count($data['tables'][$table] ?? []), "jumlah {$table} berbeda");
        }
    }

    public function test_import_rebuilds_empty_dynamic_platform(): void
    {
        $data = DynamicPlatformData::load();
        $this->assertNotNull($data);

        Schema::disableForeignKeyConstraints();
        foreach (array_reverse(DynamicPlatformData::TABLES) as $table) {
            DB::table($table)->delete();
        }
        Schema::enableForeignKeyConstraints();

        $result = DynamicPlatformData::import();
        $this->assertArrayNotHasKey('skipped', $result);

        foreach (DynamicPlatformData::TABLES as $table) {
            $this->assertSame(count($data['tables'][$table] ?? []), DB::table($table)->count(), "impor {$table} tidak lengkap");
        }

        $this->assertTrue(DynamicPlatformData::import()['skipped'] ?? false, 'impor kedua harus dilewati');
    }
}