<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** W2.1 - brand terpusat untuk website, auth, area member, dan API. DatabaseTransactions: semua dibatalkan. */
class RinovaW21Test extends TestCase
{
    use DatabaseTransactions;

    private function brand(array $values): void
    {
        foreach ($values as $k => $v) {
            Setting::set($k, $v);
        }
    }

    public function test_brand_data_defaults_and_custom_colors(): void
    {
        $this->brand(['brand_primary_color' => null, 'brand_secondary_color' => null]);
        $d = Rinova::brandData();
        $this->assertFalse($d['colors']['custom']);
        $this->assertSame(Rinova::DEFAULT_PRIMARY, $d['colors']['primary']);

        $this->brand(['brand_primary_color' => '#112233']);
        $d = Rinova::brandData();
        $this->assertTrue($d['colors']['custom']);
        $this->assertSame('#112233', $d['colors']['primary']);
        $this->assertSame('#112233', $d['colors']['secondary'], 'warna kedua ikut warna utama kalau kosong');
    }

    public function test_public_pages_use_brand(): void
    {
        $this->brand(['site_name' => 'RINOVA Tes', 'brand_primary_color' => '#112233', 'site_logo' => null]);

        foreach (['home', 'courses.index', 'blog.index', 'contact.index'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('RINOVA Tes')
                ->assertSee('--gold-primary: #112233', false);
        }
    }

    public function test_auth_pages_use_brand(): void
    {
        $this->brand(['site_name' => 'RINOVA Tes']);

        foreach (['auth.login', 'auth.register', 'auth.password.request'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('RINOVA Tes')
                ->assertDontSee('KodinginYuk');
        }

        $this->get(route('auth.password.reset', ['token' => 'abc']))->assertOk()->assertSee('RINOVA Tes');
    }

    public function test_logo_and_favicon_render(): void
    {
        $this->brand(['site_logo' => 'settings/logo-tes.png', 'site_favicon' => 'settings/fav-tes.png']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('storage/settings/logo-tes.png', false)
            ->assertSee('storage/settings/fav-tes.png', false);
        $this->get(route('auth.login'))->assertSee('storage/settings/logo-tes.png', false);
    }

    public function test_member_area_uses_brand(): void
    {
        $this->brand(['site_name' => 'RINOVA Tes']);
        $member = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);

        $this->actingAs($member)->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('RINOVA Tes')
            ->assertSee('Area Member');
    }

    public function test_site_api_has_brand_and_lines(): void
    {
        $this->brand(['site_name' => 'RINOVA Tes', 'brand_primary_color' => '#112233', 'site_whatsapp' => '6281111111111']);

        $this->getJson('/api/v1/site')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.name', 'RINOVA Tes')
            ->assertJsonPath('data.brand.name', 'RINOVA Tes')
            ->assertJsonPath('data.brand.colors.primary', '#112233')
            ->assertJsonPath('data.brand.colors.custom', true)
            ->assertJsonPath('data.contact.whatsapp_url', 'https://wa.me/6281111111111')
            ->assertJsonPath('data.lines.0.key', 'academy');
    }
}