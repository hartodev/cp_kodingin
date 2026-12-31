<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * W0.2 - fondasi RINOVA.
 * Memakai DatabaseTransactions: semua perubahan dibatalkan setelah tiap test,
 * jadi aman dijalankan pada database lokal.
 */
class RinovaFoundationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_setting_get_set_and_cache_refresh(): void
    {
        Setting::set('rinova_test_key', 'satu');
        $this->assertSame('satu', Setting::get('rinova_test_key'));

        Setting::set('rinova_test_key', 'dua');
        $this->assertSame('dua', Setting::get('rinova_test_key'));

        $this->assertSame('cadangan', Setting::get('rinova_kunci_tidak_ada', 'cadangan'));
    }

    public function test_brand_falls_back_to_config_and_default(): void
    {
        $this->assertSame('x', Rinova::brand('kunci_tidak_ada', 'x'));
        $this->assertNotEmpty(Rinova::brand('name'));
    }

    public function test_line_toggle(): void
    {
        Rinova::setLineEnabled('pay', true);
        $this->assertTrue(Rinova::lineEnabled('pay'));
        $this->assertArrayHasKey('pay', Rinova::lines(true));

        Rinova::setLineEnabled('pay', false);
        $this->assertFalse(Rinova::lineEnabled('pay'));
        $this->assertArrayNotHasKey('pay', Rinova::lines(true));

        $this->assertFalse(Rinova::lineEnabled('lini_tidak_ada'));
    }

    public function test_wib_converts_from_database_time(): void
    {
        config(['app.timezone' => 'UTC', 'app.display_timezone' => 'Asia/Jakarta']);

        $this->assertSame('07:00', Rinova::wib('2026-01-01 00:00:00', 'H:i'));
        $this->assertSame('-', Rinova::wib(null));
    }

    public function test_logged_in_user_is_redirected_from_guest_pages(): void
    {
        $user = User::query()->where('role', 'user')->first();
        if (! $user) {
            $this->markTestSkipped('Tidak ada akun ber-role user di database lokal.');
        }

        $this->actingAs($user)
            ->get(route('auth.login'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_logged_in_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        if (! $admin) {
            $this->markTestSkipped('Tidak ada akun admin di database lokal.');
        }

        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_status_command_runs(): void
    {
        $this->artisan('rinova:status')->assertExitCode(0);
    }
}