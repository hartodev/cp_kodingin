<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** W1.3 - pengaturan. DatabaseTransactions: semua perubahan dibatalkan. */
class RinovaW13Test extends TestCase
{
    use DatabaseTransactions;

    /** PNG 1x1 transparan. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);

        return $user->fresh();
    }

    private function base(array $extra = []): array
    {
        return array_merge([
            'site_name' => 'RINOVA Tes',
            'site_email' => 'tes@rinova.local',
        ], $extra);
    }

    public function test_settings_page_has_tabs_and_mail_summary(): void
    {
        $this->actingAs($this->staff('superadmin'))
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('data-tab="lini"', false)
            ->assertSee('data-tab="email"', false)
            ->assertSee('Konfigurasi email server')
            ->assertSee(route('admin.settings.test-mail'), false);
    }

    public function test_finance_role_cannot_open_settings(): void
    {
        $user = $this->staff('keuangan');

        $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.settings.update'), $this->base())->assertForbidden();
    }

    public function test_update_saves_text_colors_and_lines(): void
    {
        $this->actingAs($this->staff('superadmin'))
            ->post(route('admin.settings.update'), $this->base([
                'site_tagline' => 'Satu ekosistem',
                'brand_primary_color' => '#112233',
                'active_tab' => 'lini',
                'lines_submitted' => '1',
                'lines' => ['academy' => '1', 'tech' => '1'],
                'line_name' => ['tech' => 'Rinova Studio'],
            ]))
            ->assertRedirect(route('admin.settings.index') . '#lini')
            ->assertSessionHas('success');

        $this->assertSame('RINOVA Tes', Setting::get('site_name'));
        $this->assertSame('Satu ekosistem', Rinova::brand('tagline'));
        $this->assertSame('#112233', Setting::get('brand_primary_color'));
        $this->assertTrue(Rinova::lineEnabled('academy'));
        $this->assertTrue(Rinova::lineEnabled('tech'));
        $this->assertFalse(Rinova::lineEnabled('pay'));
        $this->assertSame('Rinova Studio', Rinova::line('tech')['name']);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('--gold-pure: #112233', false)
            ->assertSee('RINOVA Tes');
    }

    public function test_lines_untouched_when_not_submitted(): void
    {
        Rinova::setLineEnabled('academy', true);

        $this->actingAs($this->staff('superadmin'))
            ->post(route('admin.settings.update'), $this->base())
            ->assertSessionHasNoErrors();

        $this->assertTrue(Rinova::lineEnabled('academy'));
    }

    public function test_invalid_color_is_rejected(): void
    {
        $this->actingAs($this->staff('superadmin'))
            ->post(route('admin.settings.update'), $this->base(['brand_primary_color' => 'merah']))
            ->assertSessionHasErrors('brand_primary_color');
    }

    public function test_logo_upload_and_remove(): void
    {
        Storage::fake('public');
        $user = $this->staff('superadmin');
        $file = UploadedFile::fake()->createWithContent('logo.png', base64_decode(self::PNG));

        $this->actingAs($user)
            ->post(route('admin.settings.update'), $this->base(['site_logo' => $file]))
            ->assertSessionHasNoErrors();

        $path = Setting::get('site_logo');
        $this->assertStringStartsWith('settings/', (string) $path);
        Storage::disk('public')->assertExists($path);

        $this->get(route('admin.dashboard'))->assertSee('storage/' . $path, false);

        $this->actingAs($user)
            ->post(route('admin.settings.update'), $this->base(['remove_logo' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNull(Setting::get('site_logo'));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_send_test_mail(): void
    {
        $this->actingAs($this->staff('superadmin'))
            ->post(route('admin.settings.test-mail'), ['test_email' => 'penerima@rinova.local'])
            ->assertRedirect(route('admin.settings.index') . '#email')
            ->assertSessionHas('success');
    }
}