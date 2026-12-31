<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminBadges;
use App\Support\AdminMenu;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** W1.1 - layout dan menu admin baru. DatabaseTransactions: semua perubahan dibatalkan. */
class RinovaW11Test extends TestCase
{
    use DatabaseTransactions;

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);

        return $user->fresh();
    }

    private function titles(array $menu): array
    {
        return array_column($menu, 'title');
    }

    private function labels(array $menu): array
    {
        $out = [];
        foreach ($menu as $group) {
            foreach ($group['items'] as $item) {
                $out[] = $item['label'];
            }
        }

        return $out;
    }

    public function test_superadmin_sees_full_menu_and_new_layout(): void
    {
        $user = $this->staff('superadmin');

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('rinova-admin.css', false)
            ->assertSee('rvMenuSearch', false)
            ->assertSee(Rinova::brand('name', 'RINOVA'))
            ->assertSee('Super Admin')
            ->assertSee('Aplikasi Mobile')
            ->assertSee('Pengaturan');
    }

    public function test_finance_role_sees_only_its_menu(): void
    {
        $user = $this->staff('keuangan');
        $labels = $this->labels(AdminMenu::for($user));

        $this->assertContains('Dashboard', $labels);
        $this->assertContains('Order', $labels);
        $this->assertNotContains('Kursus', $labels);
        $this->assertNotContains('Pengaturan', $labels);
        $this->assertNotContains('Pengguna', $labels);

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin Keuangan')
            ->assertDontSee(route('admin.settings.index'), false);
    }

    public function test_disabled_line_hides_its_group(): void
    {
        $user = $this->staff('superadmin');
        $this->assertContains('Rinova Academy', $this->titles(AdminMenu::for($user)));

        Rinova::setLineEnabled('academy', false);
        $this->assertNotContains('Rinova Academy', $this->titles(AdminMenu::for($user)));
        $this->assertContains('Konten Website', $this->titles(AdminMenu::for($user)));
    }

    public function test_dynamic_platform_pages_keep_scope_wrapper(): void
    {
        $this->actingAs($this->staff('superadmin'))
            ->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('dp-scope', false)
            ->assertSee('dynamic-platform.css', false);
    }

    public function test_badges_are_cached_and_flushable(): void
    {
        AdminBadges::flush();
        $first = AdminBadges::all();
        $this->assertArrayHasKey('verifications', $first);
        $this->assertTrue(Cache::has(AdminBadges::CACHE_KEY));

        AdminBadges::flush();
        $this->assertFalse(Cache::has(AdminBadges::CACHE_KEY));
    }

    public function test_admin_login_page_links_back_to_website(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('href="' . route('home') . '"', false)
            ->assertSee(Rinova::brand('name', 'RINOVA'))
            ->assertDontSee('KodinginYuk</h1>', false);
    }
}