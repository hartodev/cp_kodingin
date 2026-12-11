<?php

namespace Database\Seeders;

use App\Models\AppComponentDefinition;
use App\Support\ComponentCatalog;
use Illuminate\Database\Seeder;

class ComponentDefinitionSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang kali: komponen yang sudah ada diperbarui, bukan digandakan.
     * Kolom status tidak disentuh agar komponen yang sudah dinonaktifkan tidak aktif kembali.
     */
    public function run(): void
    {
        foreach (ComponentCatalog::all() as $definition) {
            $key = $definition['key'];
            unset($definition['key']);

            AppComponentDefinition::updateOrCreate(['key' => $key], $definition);
        }
    }
}
