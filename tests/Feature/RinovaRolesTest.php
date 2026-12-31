<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RinovaRoles;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * W0.3 - peran dan izin. Memakai DatabaseTransactions (aman untuk database lokal).
 */
class RinovaRolesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_roles_and_permissions_exist(): void
    {
        RinovaRoles::sync();

        foreach (array_keys(RinovaRoles::roles()) as $name) {
            $this->assertNotNull(Role::findByName($name, RinovaRoles::GUARD), "peran {$name} belum ada");
        }
    }

    public function test_existing_accounts_have_roles(): void
    {
        $this->assertSame(0, User::withTrashed()->whereDoesntHave('roles')->count(), 'masih ada akun tanpa peran');

        foreach (User::query()->where('role', 'admin')->get() as $admin) {
            $this->assertTrue($admin->hasAnyRole(RinovaRoles::staffRoles()), "admin {$admin->email} belum punya peran staf");
        }
    }

    public function test_superadmin_can_everything(): void
    {
        $user = $this->makeUser('admin');
        $user->syncRoles(['superadmin']);

        $this->assertTrue($user->fresh()->can('peran.kelola'));
        $this->assertTrue($user->fresh()->can('izin.yang.tidak.ada'));
    }

    public function test_admin_and_finance_limits(): void
    {
        $admin = $this->makeUser('admin');
        $admin->syncRoles(['admin']);
        $this->assertTrue($admin->fresh()->can('academy.kelola'));
        $this->assertFalse($admin->fresh()->can('peran.kelola'));

        $finance = $this->makeUser('admin');
        $finance->syncRoles(['keuangan']);
        $this->assertTrue($finance->fresh()->can('keuangan.kelola'));
        $this->assertFalse($finance->fresh()->can('academy.kelola'));
    }

    public function test_new_user_gets_member_role_automatically(): void
    {
        $user = $this->makeUser('user');

        $this->assertTrue($user->fresh()->hasRole('member'));
        $this->assertFalse($user->fresh()->can('dashboard.lihat'));
    }

    public function test_roles_command_runs(): void
    {
        $this->artisan('rinova:roles')->assertExitCode(0);
    }

    private function makeUser(string $type): User
    {
        return User::create([
            'name' => 'Tes ' . $type,
            'email' => 'tes-' . Str::lower(Str::random(10)) . '@rinova.test',
            'password' => 'rahasia123',
            'role' => $type,
        ]);
    }
}