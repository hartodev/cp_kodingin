@extends('admin.layouts.app')

@section('title', 'Pengguna')
@section('page_title', 'Pengguna')

@php
    $tabs = ['member' => ['Member & layanan', 'fas fa-user'], 'staf' => ['Staf', 'fas fa-user-shield'], 'semua' => ['Semua', 'fas fa-users']];
    $canManage = auth()->user()->can('pengguna.kelola');
    $roleOptions = collect($roles)->filter(fn ($r) => $tab === 'semua' || ($tab === 'staf') === $r['staff']);
@endphp

@section('content')

<div class="rv-toolbar">
    <div class="rv-tabs rv-tabs-inline">
        @foreach ($tabs as $key => [$label, $icon])
            <a href="{{ route('admin.users.index', ['tipe' => $key]) }}" class="rv-tab {{ $tab === $key ? 'active' : '' }}">
                <i class="{{ $icon }}"></i> <span>{{ $label }}</span> <em class="rv-badge is-zero">{{ $counts[$key] }}</em>
            </a>
        @endforeach
    </div>
    <div class="rv-toolbar-actions">
        @can('peran.kelola')
            <a href="{{ route('admin.roles.index') }}" class="btn-secondary"><i class="fas fa-key"></i> Peran & izin</a>
        @endcan
        @if ($canManage)
            <a href="{{ route('admin.users.create', ['tipe' => $tab === 'staf' ? 'staf' : 'member']) }}" class="btn-primary">
                <i class="fas fa-plus"></i> Tambah {{ $tab === 'staf' ? 'staf' : 'pengguna' }}
            </a>
        @endif
    </div>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.users.index') }}" class="rv-filter">
        <input type="hidden" name="tipe" value="{{ $tab }}">
        <input type="text" name="search" class="form-control" placeholder="Cari nama atau email..." value="{{ request('search') }}">
        <select name="peran" class="form-control">
            <option value="">Semua peran</option>
            @foreach ($roleOptions as $name => $def)
                <option value="{{ $name }}" {{ $roleFilter === $name ? 'selected' : '' }}>{{ $def['label'] }}</option>
            @endforeach
        </select>
        @if ($tab !== 'staf')
            <select name="verified" class="form-control">
                <option value="">Status YouTube</option>
                <option value="yes" {{ request('verified') === 'yes' ? 'selected' : '' }}>Sudah verifikasi</option>
                <option value="no" {{ request('verified') === 'no' ? 'selected' : '' }}>Belum verifikasi</option>
            </select>
        @endif
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if (request()->hasAny(['search', 'peran', 'verified']))
            <a href="{{ route('admin.users.index', ['tipe' => $tab]) }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
    </form>
</div>

<div class="data-section">
    <div class="section-header">
        <div class="section-title">
            <div class="section-icon"><i class="fas fa-users"></i></div>
            {{ $tabs[$tab][0] }}
            <span class="rv-muted">({{ $users->total() }})</span>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Peran</th>
                    @if ($tab !== 'staf')
                        <th>YouTube</th>
                        <th>Kursus</th>
                    @endif
                    <th>Bergabung</th>
                    <th style="width:130px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="rv-cell-user">
                                <span class="rv-avatar">{{ strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                                <div>
                                    <a href="{{ route('admin.users.show', $user) }}" class="rv-link"><strong>{{ $user->name }}</strong></a>
                                    @if ($user->is(auth()->user())) <span class="rv-chip">kamu</span> @endif
                                    <div class="rv-muted">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @forelse ($user->roles as $role)
                                <span class="rv-role rv-role-{{ $role->name }}">{{ \App\Support\RinovaRoles::label($role->name) }}</span>
                            @empty
                                <span class="rv-muted">-</span>
                            @endforelse
                        </td>
                        @if ($tab !== 'staf')
                            <td>
                                @if ($user->is_youtube_verified)
                                    <span class="status verified"><i class="fas fa-check"></i> Ya</span>
                                @else
                                    <span class="status inactive">Belum</span>
                                @endif
                            </td>
                            <td><strong>{{ $user->enrollments_count }}</strong></td>
                        @endif
                        <td class="rv-muted">@wib($user->created_at, 'd M Y')</td>
                        <td>
                            <a href="{{ route('admin.users.show', $user) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a>
                            @if ($canManage)
                                <a href="{{ route('admin.users.edit', $user) }}" class="action-btn" title="Ubah"><i class="fas fa-edit"></i></a>
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="action-btn danger" title="Hapus"
                                            data-confirm="Hapus akun {{ $user->name }}? Akun bisa dipulihkan dari database (soft delete).">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endunless
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state"><i class="fas fa-users"></i><p>Tidak ada pengguna yang cocok.</p></div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="pagination">{{ $users->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection