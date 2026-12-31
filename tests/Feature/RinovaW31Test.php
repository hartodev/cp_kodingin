<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\LegalText;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W3.1 - landing page dan halaman legal. DatabaseTransactions: semua dibatalkan. */
class RinovaW31Test extends TestCase
{
    use DatabaseTransactions;

    public function test_home_shows_all_lines(): void
    {
        Setting::set('site_name', 'RINOVA Tes');
        Rinova::setLineEnabled('academy', true);
        Rinova::setLineEnabled('pay', false);

        $res = $this->get(route('home'))->assertOk()->assertSee('RINOVA Tes')->assertSee('id="layanan"', false);
        foreach (Rinova::lines() as $line) {
            $res->assertSee($line['name']);
        }
        $res->assertSee('Segera')->assertDontSee('Master Skills');
    }

    public function test_home_whatsapp_link_uses_settings(): void
    {
        Setting::set('site_whatsapp', '081234567890');

        $this->get(route('home'))->assertOk()->assertSee('https://wa.me/6281234567890', false);
        $this->assertSame('https://wa.me/6281234567890', Rinova::whatsappUrl());
    }

    public function test_legal_pages_and_redirects(): void
    {
        Setting::set('site_name', 'RINOVA Tes');
        foreach (['page_terms', 'page_privacy', 'page_delete_account'] as $k) {
            Setting::set($k, null);
        }

        $this->get(route('legal.terms'))->assertOk()->assertSee('Syarat')->assertSee('RINOVA Tes');
        $this->get(route('legal.privacy'))->assertOk()->assertSee('Pelindungan Data Pribadi')->assertSee('hapus-akun', false);
        $this->get(route('legal.delete-account'))->assertOk()->assertSee('Data yang dihapus');
        $this->get('/terms')->assertRedirect('/syarat');
        $this->get('/privacy')->assertRedirect('/privasi');
    }

    public function test_custom_legal_text_is_escaped(): void
    {
        Setting::set('page_terms', "# Judul Khusus\n\nParagraf satu.\n\n- butir A\n- butir B\n\n<script>alert(1)</script>");

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('<h2>Judul Khusus</h2>', false)
            ->assertSee('<li>butir A</li>', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $html = LegalText::toHtml("## Sub\nbaris 1\nbaris 2");
        $this->assertStringContainsString('<h3>Sub</h3>', $html);
        $this->assertStringContainsString('baris 1<br>baris 2', $html);
    }

    public function test_register_and_footer_link_to_legal(): void
    {
        $this->get(route('auth.register'))->assertOk()->assertSee(route('legal.terms'), false)->assertSee(route('legal.privacy'), false);
        $this->get(route('courses.index'))->assertOk()->assertSee(route('legal.privacy'), false);
    }

    public function test_settings_saves_legal_and_updates_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $admin->syncRoles(['superadmin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin->fresh())
            ->get(route('admin.settings.index'))->assertOk()->assertSee('data-tab="legal"', false);

        $this->actingAs($admin->fresh())->post(route('admin.settings.update'), [
            'site_name' => 'RINOVA Tes',
            'site_email' => 'tes@rinova.local',
            'page_privacy' => "# Privasi Baru\n\nIsi.",
        ])->assertSessionHasNoErrors();

        $this->assertSame("# Privasi Baru\n\nIsi.", Setting::get('page_privacy'));
        $this->assertNotEmpty(Setting::get('page_privacy_updated'));
        $this->get(route('legal.privacy'))->assertSee('Privasi Baru')->assertSee(Setting::get('page_privacy_updated'));
    }
}