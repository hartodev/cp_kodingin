<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RinovaRoles;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W1.4 - pengguna, peran, dan kunci rute per izin. DatabaseTransactions: semua dibatalkan. */
class RinovaW14Test extends TestCase
{
    use DatabaseTransactions;

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function newAccount(array $roles): array
    {
        return [
            'name' => 'Akun Tes',
            'email' => 'akun-' . Str::lower(Str::random(8)) . '@rinova.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'roles' => $roles,
        ];
    }

    public function test_routes_are_locked_per_permission(): void
    {
        $finance = $this->staff('keuangan');
        $this->actingAs($finance)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($finance)->get(route('admin.courses.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('admin.blogs.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('admin.applications.index'))->assertForbidden();

        $admin = $this->staff('admin');
        $this->actingAs($admin)->get(route('admin.courses.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_users_index_tabs(): void
    {
        $super = $this->staff('superadmin');
        $other = $this->staff('keuangan');

        $this->actingAs($super)->get(route('admin.users.index', ['tipe' => 'staf']))
            ->assertOk()->assertSee($other->email)->assertSee('Admin Keuangan');

        $this->actingAs($super)->get(route('admin.users.index', ['tipe' => 'member']))
            ->assertOk()->assertDontSee($other->email);

        $this->actingAs($super)->get(route('admin.users.index', ['tipe' => 'staf', 'peran' => 'keuangan']))
            ->assertOk()->assertSee($other->email);
    }

    public function test_superadmin_creates_finance_staff(): void
    {
        $data = $this->newAccount(['keuangan']);

        $this->actingAs($this->staff('superadmin'))
            ->post(route('admin.users.store'), $data)
            ->assertSessionHasNoErrors();

        $user = User::where('email', $data['email'])->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->hasRole('keuangan'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_admin_cannot_grant_staff_roles(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newAccount(['admin']))
            ->assertSessionHasErrors('roles.0');

        $data = $this->newAccount(['member']);
        $this->actingAs($admin)->post(route('admin.users.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame('user', User::where('email', $data['email'])->value('role'));
    }

    public function test_admin_cannot_touch_superadmin(): void
    {
        $super = $this->staff('superadmin');
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.users.edit', $super))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $super))->assertForbidden();
        $this->assertNotNull($super->fresh());
    }

    public function test_cannot_drop_own_superadmin_or_delete_self(): void
    {
        $super = $this->staff('superadmin');

        $this->actingAs($super)->put(route('admin.users.update', $super), [
            'name' => $super->name,
            'email' => $super->email,
            'roles' => ['admin'],
        ])->assertSessionHas('error');
        $this->assertTrue($super->fresh()->hasRole('superadmin'));

        $this->actingAs($super)->delete(route('admin.users.destroy', $super))->assertSessionHas('error');
        $this->assertNotNull(User::find($super->id));
    }

    public function test_demote_staff_to_member_changes_account_type(): void
    {
        $super = $this->staff('superadmin');
        $target = $this->staff('admin');

        $this->actingAs($super)->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'roles' => ['member'],
        ])->assertSessionHasNoErrors();

        $target->refresh();
        $this->assertSame('user', $target->role);
        $this->assertTrue($target->hasRole('member'));
        $this->assertFalse($target->hasRole('admin'));
    }

    public function test_role_matrix_update_reset_and_sync_keeps_changes(): void
    {
        $super = $this->staff('superadmin');
        $admin = $this->staff('admin');

        $this->actingAs($super)->get(route('admin.roles.index'))->assertOk()->assertSee('peran-keuangan', false);

        $this->actingAs($super)->put(route('admin.roles.update', 'admin'), ['permissions' => ['dashboard.lihat']])
            ->assertSessionHas('success');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->assertFalse($admin->fresh()->can('academy.kelola'));

        RinovaRoles::sync();
        $this->assertSame(1, Role::findByName('admin')->permissions()->count(), 'sync biasa tidak boleh menimpa');

        $this->actingAs($super)->put(route('admin.roles.update', 'admin'), ['reset' => '1'])->assertSessionHas('success');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->assertTrue($admin->fresh()->can('academy.kelola'));

        $this->actingAs($super)->put(route('admin.roles.update', 'superadmin'), ['permissions' => []])
            ->assertSessionHas('error');
    }
}