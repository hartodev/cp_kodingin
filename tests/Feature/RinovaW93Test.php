<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PublicConfigService;
use Database\Seeders\RinovaMobileDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W9.3 - Pratinjau HP. */
class RinovaW93Test extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        app(PublicConfigService::class)->forget(RinovaMobileDemoSeeder::APP_KEY);
        parent::tearDown();
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    public function test_preview_published_and_frozen(): void
    {
        $this->seed(RinovaMobileDemoSeeder::class);
        $admin = $this->staff('superadmin');

        $this->actingAs($admin)->get(route('admin.mobile-preview', ['app' => RinovaMobileDemoSeeder::APP_KEY]))
            ->assertOk()->assertSee('mpPhone')->assertSee('courses_table', false)->assertSee('Publikasi v');

        $this->actingAs($admin)->get(route('admin.mobile-preview', ['app' => RinovaMobileDemoSeeder::APP_KEY, 'source' => 'frozen']))
            ->assertOk()->assertSee('contact_form', false);
    }

    public function test_preview_permission(): void
    {
        $this->actingAs($this->staff('keuangan'))->get(route('admin.mobile-preview'))->assertForbidden();
    }
}