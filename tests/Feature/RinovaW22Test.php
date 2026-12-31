<?php

namespace Tests\Feature;

use App\Enums\VersionStatus;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use App\Services\BrandSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W2.2 - sinkron brand ke aplikasi Dynamic Platform. DatabaseTransactions: semua dibatalkan. */
class RinovaW22Test extends TestCase
{
    use DatabaseTransactions;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private function app(): Application
    {
        $app = Application::query()->where('key', 'kodingin')->first();
        if (! $app) {
            $this->markTestSkipped('Aplikasi kodingin tidak ada di database lokal.');
        }

        return $app;
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function brand(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('settings/logo-tes.png', base64_decode(self::PNG));
        Storage::disk('public')->put('settings/fav-tes.png', base64_decode(self::PNG) . 'x');
        foreach ([
            'site_name' => 'RINOVA Tes',
            'site_tagline' => 'Satu ekosistem',
            'site_logo' => 'settings/logo-tes.png',
            'site_favicon' => 'settings/fav-tes.png',
            'brand_primary_color' => '#112233',
            'brand_secondary_color' => '#445566',
        ] as $k => $v) {
            Setting::set($k, $v);
        }
    }

    public function test_page_shows_plan(): void
    {
        $app = $this->app();
        $this->brand();

        $this->actingAs($this->staff('superadmin'))
            ->get(route('admin.applications.brand-sync.show', $app))
            ->assertOk()
            ->assertSee('RINOVA Tes')
            ->assertSee('#112233')
            ->assertSee('Jalankan Sinkron');

        $this->actingAs($this->staff('superadmin'))
            ->get(route('admin.applications.index'))
            ->assertSee(route('admin.applications.brand-sync.show', $app), false);
    }

    public function test_sync_updates_identity_assets_and_theme_and_is_repeatable(): void
    {
        $app = $this->app();
        $this->brand();

        $this->actingAs($this->staff('superadmin'))
            ->post(route('admin.applications.brand-sync.run', $app), [
                'identity' => '1', 'assets' => '1', 'theme' => '1', 'freeze' => '1',
            ])
            ->assertRedirect(route('admin.applications.brand-sync.show', $app))
            ->assertSessionHas('brand_sync_result');

        $app->refresh();
        $this->assertSame('RINOVA Tes', $app->name);
        $this->assertSame('RINOVA Tes', $app->mobile_name);
        $this->assertTrue($app->brandings()->where('slot', 'logo')->where('platform', 'mobile')->exists());
        $this->assertTrue($app->brandings()->where('slot', 'splash_logo')->where('platform', 'mobile')->exists());
        $this->assertNotNull($app->icon_asset_id);

        $theme = $app->themes()->where('platform', 'mobile')->where('is_default', true)->first();
        if ($theme) {
            $latest = $theme->versions()->orderByDesc('version_number')->first();
            $this->assertSame(VersionStatus::Published, $latest->status);
            $this->assertSame('#112233', $latest->tokens['light']['colors']['primary']);
            $this->assertSame('#445566', $latest->tokens['light']['colors']['secondary']);
            $this->assertSame('#112233', $latest->tokens['light']['colors']['app_bar'], 'warna gelap ikut ke AppBar');
            $countBefore = $theme->versions()->count();
        }

        $assetCount = $app->assets()->count();
        $again = app(BrandSyncService::class)->sync($app->fresh(), [], null);

        $this->assertSame([], $again['changes'], 'sinkron kedua tidak boleh mengubah apa pun');
        $this->assertSame($assetCount, $app->assets()->count());
        if (isset($countBefore)) {
            $this->assertSame($countBefore, $theme->versions()->count());
        }
    }

    public function test_light_primary_keeps_app_bar(): void
    {
        $app = $this->app();
        $this->brand();
        Setting::set('brand_primary_color', '#F4C430');

        $theme = $app->themes()->where('platform', 'mobile')->where('is_default', true)->first();
        if (! $theme) {
            $this->markTestSkipped('Tema mobile tidak ada.');
        }
        $before = $theme->versions()->orderByDesc('version_number')->first()->tokens['light']['colors']['app_bar'] ?? null;

        app(BrandSyncService::class)->sync($app, ['identity' => false, 'assets' => false], null);

        $latest = $theme->versions()->orderByDesc('version_number')->first();
        $this->assertSame('#F4C430', $latest->tokens['light']['colors']['primary']);
        $this->assertSame(strtoupper((string) $before), $latest->tokens['light']['colors']['app_bar']);
    }

    public function test_requires_aplikasi_permission(): void
    {
        $app = $this->app();

        $this->actingAs($this->staff('keuangan'))
            ->get(route('admin.applications.brand-sync.show', $app))
            ->assertForbidden();
    }

    public function test_command_plan_runs(): void
    {
        $this->app();
        $this->artisan('rinova:brand-sync', ['app' => 'kodingin', '--plan' => true])->assertExitCode(0);
    }
}