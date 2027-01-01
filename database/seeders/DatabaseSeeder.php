<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Urutan seeding RINOVA.
 *
 *   php artisan migrate --seed        (instalasi baru)
 *   php artisan db:seed               (aman diulang untuk bagian dasar)
 *
 * Data contoh (user dummy, kursus, blog, order) hanya diisi kalau
 * RINOVA_SEED_DEMO=true, atau bawaannya di lingkungan selain production.
 * JANGAN jalankan seeder contoh di database production yang sudah berisi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Dasar: peran dan izin, sakelar lini, identitas situs.
        $this->call(RinovaBaseSeeder::class);

        // 2. Data contoh (opsional).
        if ($this->shouldSeedDemo()) {
            $this->call([
                // Urutan penting, ikuti dependensi FK.
                UserSeeder::class,
                SettingSeeder::class,
                SocialLinkSeeder::class,
                BannerSeeder::class,
                CourseCategorySeeder::class,
                CourseLevelSeeder::class,
                CourseSeeder::class,
                TagSeeder::class,
                PortfolioSeeder::class,
                BlogCategorySeeder::class,
                BlogSeeder::class,
                TestimonialSeeder::class,
                FaqSeeder::class,
                OrderSeeder::class,       // order + verifikasi YouTube + enrollment
                ReviewSeeder::class,
                LessonProgressSeeder::class,
                PpobSampleSeeder::class,  // produk PPOB contoh (nonaktif)
                TechSampleSeeder::class,  // lead + penawaran contoh Rinova Tech
                DigitalSampleSeeder::class, // produk digital contoh
                MarketSampleSeeder::class,  // toko + produk market contoh
                WalletSampleSeeder::class,  // saldo contoh member pertama
            ]);
        } else {
            $this->command?->info('Data contoh dilewati (RINOVA_SEED_DEMO tidak aktif).');
        }

        // 3. Pastikan ada superadmin (sebelum Dynamic Platform, karena
        //    data publikasi menyimpan id admin yang menerbitkan).
        $this->call(RinovaAdminSeeder::class);

        // 4. Dynamic Platform (aplikasi mobile) dari file JSON.
        $this->call(DynamicPlatformSeeder::class);

        // 5. Contoh lengkap menu Aplikasi Mobile (W9.2): aplikasi "rinova-demo".
        if ($this->shouldSeedDemo()) {
            $this->call(RinovaMobileDemoSeeder::class);
        }
    }

    private function shouldSeedDemo(): bool
    {
        $flag = env('RINOVA_SEED_DEMO');

        if ($flag === null || $flag === '') {
            return ! app()->environment('production');
        }

        return filter_var($flag, FILTER_VALIDATE_BOOLEAN);
    }
}