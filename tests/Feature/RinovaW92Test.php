<?php

namespace Tests\Feature;

use App\Models\AppConfigPublication;
use App\Models\Application;
use App\Services\PublicConfigService;
use Database\Seeders\RinovaMobileDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** W9.2 - seeder contoh menu Aplikasi Mobile. */
class RinovaW92Test extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        app(PublicConfigService::class)->forget(RinovaMobileDemoSeeder::APP_KEY);
        parent::tearDown();
    }

    public function test_demo_app_is_built_and_published(): void
    {
        $this->seed(RinovaMobileDemoSeeder::class);

        $app = Application::where('key', RinovaMobileDemoSeeder::APP_KEY)->firstOrFail();
        $this->assertSame(5, $app->dataSources()->count());
        $this->assertSame(1, $app->themes()->count());
        $this->assertSame(1, $app->templates()->count());
        $this->assertSame(2, $app->layouts()->count());
        $this->assertSame(1, $app->navigationMenus()->count());

        $pub = AppConfigPublication::where('application_id', $app->id)->where('platform', 'mobile')->first();
        $this->assertNotNull($pub);
        $pages = collect($pub->snapshot['pages'])->pluck('key')->all();
        foreach (['home', 'profile', 'faq', 'courses', 'contact'] as $page) {
            $this->assertContains($page, $pages);
        }

        // Seeder kedua kali tidak menggandakan.
        $this->seed(RinovaMobileDemoSeeder::class);
        $this->assertSame(1, Application::where('key', RinovaMobileDemoSeeder::APP_KEY)->count());
    }

    public function test_public_api_serves_demo_config(): void
    {
        $this->seed(RinovaMobileDemoSeeder::class);
        app(PublicConfigService::class)->forget(RinovaMobileDemoSeeder::APP_KEY);
        $base = '/api/v1/app/' . RinovaMobileDemoSeeder::APP_KEY . '/mobile';

        $this->getJson("$base/version")->assertOk();
        $this->getJson("$base/config")->assertOk()->assertSee('courses_table')->assertSee('home_banner');
        $this->getJson("$base/navigation")->assertOk()->assertSee('Kursus');
        $this->getJson("$base/theme")->assertOk()->assertSee('Poppins');
        $this->getJson("$base/layouts/contact")->assertOk()->assertSee('contact_form');
    }
}