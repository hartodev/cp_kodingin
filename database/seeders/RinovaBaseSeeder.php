<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\RinovaRoles;
use Illuminate\Database\Seeder;

/**
 * Data dasar RINOVA. Aman dijalankan berulang (hanya mengisi yang belum ada):
 *   - peran dan izin
 *   - sakelar lini (line_{key}_enabled)
 *   - identitas situs bawaan (nama, tagline, deskripsi)
 */
class RinovaBaseSeeder extends Seeder
{
    public function run(): void
    {
        $sync = RinovaRoles::sync();
        $this->command?->info("Peran dan izin: {$sync['roles']} peran, {$sync['permissions']} izin.");

        foreach ((array) config('rinova.lines', []) as $key => $def) {
            if (Setting::get("line_{$key}_enabled") === null) {
                Setting::set("line_{$key}_enabled", ! empty($def['enabled']) ? '1' : '0');
            }
        }

        $defaults = [
            'site_name' => config('rinova.brand.name'),
            'site_tagline' => config('rinova.brand.tagline'),
            'site_description' => config('rinova.brand.description'),
        ];

        foreach ($defaults as $key => $value) {
            if (Setting::get($key) === null && $value !== null) {
                Setting::set($key, $value);
            }
        }
    }
}