<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RinovaRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pengguna (W1.4).
 *
 * Izin:
 *   pengguna.lihat  -> daftar dan detail (dipasang di rute)
 *   pengguna.kelola -> tambah, ubah, hapus
 *   peran.kelola    -> memberi atau mencabut peran STAF (superadmin, admin, keuangan)
 *
 * Pengaman:
 *   - hanya superadmin yang boleh mengubah, menghapus, atau memberi peran superadmin;
 *   - akun tidak bisa menghapus dirinya sendiri;
 *   - superadmin terakhir tidak bisa dicabut atau dihapus.
 */
class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:pengguna.kelola')->except(['index', 'show']);
    }

    public function index(Request $request)
    {
        $tab = in_array($request->input('tipe'), ['member', 'staf', 'semua'], true) ? $request->input('tipe') : 'member';
        $roleFilter = array_key_exists((string) $request->input('peran'), RinovaRoles::roles()) ? $request->input('peran') : null;
        $search = trim((string) $request->input('search'));

        $users = User::query()
            ->with('roles')
            ->withCount(['enrollments' => fn ($q) => $q->where('have_access', true)])
            ->when($tab === 'member', fn ($q) => $q->where('role', '!=', 'admin'))
            ->when($tab === 'staf', fn ($q) => $q->where('role', 'admin'))
            ->when($roleFilter, fn ($q) => $q->role($roleFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($request->filled('verified'), fn ($q) => $q->where('is_youtube_verified', $request->input('verified') === 'yes'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'member' => User::where('role', '!=', 'admin')->count(),
            'staf' => User::where('role', 'admin')->count(),
        ];
        $counts['semua'] = $counts['member'] + $counts['staf'];

        return view('admin.users.index', [
            'users' => $users,
            'tab' => $tab,
            'roleFilter' => $roleFilter,
            'counts' => $counts,
            'roles' => RinovaRoles::roles(),
        ]);
    }

    public function show(User $user)
    {
        $user->load(['enrollments.course', 'orders.items.course', 'reviews.course']);

        return view('admin.users.show', compact('user'));
    }

    public function create(Request $request)
    {
        $user = new User();
        $preset = $request->input('tipe') === 'staf' ? ['admin'] : ['member'];

        return view('admin.users.form', [
            'user' => $user,
            'selectedRoles' => old('roles', $preset),
            'assignable' => $this->assignableRoles($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $data = $this->validated($request, null, $actor);

        $user = DB::transaction(function () use ($data) {
            $user = new User();
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'headline' => $data['headline'] ?? null,
                'bio' => $data['bio'] ?? null,
                'role' => $this->accountType($data['roles']),
                'email_verified_at' => now(),
            ])->save();

            $user->syncRoles($data['roles']);
            RinovaRoles::syncAccountType($user);

            return $user;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function edit(Request $request, User $user)
    {
        $this->guardTarget($request->user(), $user);

        return view('admin.users.form', [
            'user' => $user,
            'selectedRoles' => old('roles', $user->getRoleNames()->all()),
            'assignable' => $this->assignableRoles($request->user()),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $actor = $request->user();
        $this->guardTarget($actor, $user);
        $data = $this->validated($request, $user, $actor);

        $assignable = array_keys($this->assignableRoles($actor));
        $current = $user->getRoleNames()->all();
        // Peran yang tidak boleh diatur oleh actor tetap seperti semula.
        $roles = array_values(array_unique(array_merge(
            array_intersect($data['roles'], $assignable),
            array_diff($current, $assignable)
        )));
        if ($roles === []) {
            $roles = ['member'];
        }

        if (in_array('superadmin', $current, true) && ! in_array('superadmin', $roles, true) && $this->superadminCount() <= 1) {
            return back()->withInput()->with('error', 'Ini superadmin terakhir. Tambahkan superadmin lain dulu sebelum mencabut perannya.');
        }
        if ($actor->is($user) && in_array('superadmin', $current, true) && ! in_array('superadmin', $roles, true)) {
            return back()->withInput()->with('error', 'Kamu tidak bisa mencabut peran superadmin dari akunmu sendiri.');
        }

        DB::transaction(function () use ($user, $data, $roles) {
            $fill = [
                'name' => $data['name'],
                'email' => $data['email'],
                'headline' => $data['headline'] ?? null,
                'bio' => $data['bio'] ?? null,
            ];
            if (! empty($data['password'])) {
                $fill['password'] = Hash::make($data['password']);
            }
            $user->forceFill($fill)->save();
            $user->syncRoles($roles);
            RinovaRoles::syncAccountType($user);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user)
    {
        $actor = $request->user();
        $this->guardTarget($actor, $user);

        if ($actor->is($user)) {
            return back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }
        if ($user->hasRole('superadmin') && $this->superadminCount() <= 1) {
            return back()->with('error', 'Superadmin terakhir tidak bisa dihapus.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index', ['tipe' => $user->role === 'admin' ? 'staf' : 'member'])
            ->with('success', "Akun {$name} berhasil dihapus.");
    }

    // ------------------------------------------------------------------

    /** Peran yang boleh diberikan oleh actor: nama => label. */
    private function assignableRoles(User $actor): array
    {
        $out = [];
        foreach (RinovaRoles::roles() as $name => $def) {
            if ($def['staff'] && ! $actor->can('peran.kelola')) {
                continue;
            }
            if ($name === 'superadmin' && ! $actor->hasRole('superadmin')) {
                continue;
            }
            $out[$name] = $def;
        }

        return $out;
    }

    private function validated(Request $request, ?User $user, User $actor): array
    {
        $allowed = array_keys($this->assignableRoles($actor));
        $isCreate = $user === null;

        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'headline' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'roles' => [$isCreate ? 'required' : 'nullable', 'array'],
            'roles.*' => ['string', Rule::in($allowed)],
        ], [
            'roles.required' => 'Pilih minimal satu peran.',
            'roles.*.in' => 'Ada peran yang tidak boleh kamu berikan.',
        ], [
            'name' => 'nama',
            'roles' => 'peran',
        ]) + ['roles' => []];
    }

    private function guardTarget(User $actor, User $target): void
    {
        if ($target->hasRole('superadmin') && ! $actor->hasRole('superadmin')) {
            abort(403, 'Hanya superadmin yang boleh mengubah akun superadmin.');
        }
        if ($target->role === 'admin' && ! $actor->is($target) && ! $actor->can('peran.kelola')) {
            abort(403, 'Mengubah akun staf butuh izin peran.kelola.');
        }
    }

    private function accountType(array $roles): string
    {
        return array_intersect($roles, RinovaRoles::staffRoles()) ? 'admin' : 'user';
    }

    private function superadminCount(): int
    {
        return User::role('superadmin')->count();
    }
}