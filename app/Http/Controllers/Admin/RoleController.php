<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\RinovaRoles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran & izin (W1.4). Rute dikunci dengan izin peran.kelola.
 * Superadmin selalu punya semua izin dan tidak bisa diubah.
 */
class RoleController extends Controller
{
    public function index()
    {
        $roles = [];
        foreach (RinovaRoles::roles() as $name => $def) {
            $model = Role::findOrCreate($name, RinovaRoles::GUARD);
            $roles[$name] = [
                'name' => $name,
                'label' => $def['label'],
                'staff' => $def['staff'],
                'locked' => $def['permissions'] === '*',
                'permissions' => $model->permissions->pluck('name')->all(),
                'defaults' => RinovaRoles::defaultPermissions($name),
                'users' => User::role($name)->count(),
            ];
        }

        return view('admin.roles.index', [
            'roles' => $roles,
            'groups' => RinovaRoles::groupedPermissions(),
        ]);
    }

    public function update(Request $request, string $role)
    {
        $def = RinovaRoles::roles()[$role] ?? abort(404);

        if ($def['permissions'] === '*') {
            return back()->with('error', 'Izin superadmin tidak bisa diubah: superadmin selalu boleh semuanya.');
        }

        $data = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(array_keys(RinovaRoles::permissions()))],
            'reset' => 'nullable|boolean',
        ]);

        $model = Role::findByName($role, RinovaRoles::GUARD);
        $before = $model->permissions->pluck('name')->sort()->values()->all();
        $after = $request->boolean('reset') ? RinovaRoles::defaultPermissions($role) : array_values($data['permissions'] ?? []);

        $model->syncPermissions($after);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        sort($after);
        ActivityLog::record('roles.update', "Izin peran {$def['label']} diubah", $model, [
            'ditambah' => array_values(array_diff($after, $before)),
            'dicabut' => array_values(array_diff($before, $after)),
        ], $request->user(), 200);

        return redirect()->to(route('admin.roles.index') . '#peran-' . $role)
            ->with('success', $request->boolean('reset')
                ? "Izin {$def['label']} dikembalikan ke bawaan."
                : "Izin {$def['label']} disimpan (" . count($after) . ' izin).');
    }
}