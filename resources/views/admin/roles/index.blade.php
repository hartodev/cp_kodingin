@extends('admin.layouts.app')

@section('title', 'Peran & Izin')
@section('page_title', 'Peran & Izin')

@section('content')

<div class="alert alert-info rv-alert-stay">
    <i class="fas fa-info-circle"></i>
    <span>
        Centang izin untuk setiap peran staf, lalu klik <strong>Simpan</strong> di kartu peran itu.
        Perubahan langsung berlaku untuk semua akun dengan peran tersebut. Superadmin selalu punya semua izin.
    </span>
</div>

@foreach ($roles as $name => $role)
    @continue(! $role['staff'])
    <form method="POST" action="{{ route('admin.roles.update', $name) }}" class="card rv-role-card" id="peran-{{ $name }}">
        @csrf @method('PUT')
        <div class="rv-role-head">
            <div>
                <span class="rv-role rv-role-{{ $name }}">{{ $role['label'] }}</span>
                <span class="rv-muted">{{ $role['users'] }} akun &middot;
                    {{ $role['locked'] ? 'semua izin' : count($role['permissions']) . ' izin' }}</span>
            </div>
            <div class="rv-toolbar-actions">
                <a href="{{ route('admin.users.index', ['tipe' => 'staf', 'peran' => $name]) }}" class="btn-secondary rv-btn-sm">Lihat akun</a>
                @unless ($role['locked'])
                    <button type="submit" name="reset" value="1" class="btn-secondary rv-btn-sm"
                        data-confirm="Kembalikan izin {{ $role['label'] }} ke bawaan?">Bawaan</button>
                    <button type="submit" class="btn-primary rv-btn-sm"><i class="fas fa-save"></i> Simpan</button>
                @endunless
            </div>
        </div>

        <div class="rv-perm-grid">
            @foreach ($groups as $prefix => $group)
                <div class="rv-perm-group">
                    <div class="rv-perm-title">{{ $group['label'] }}</div>
                    @foreach ($group['items'] as $perm => $desc)
                        @php
                            $checked = $role['locked'] || in_array($perm, $role['permissions'], true);
                            $isDefault = in_array($perm, $role['defaults'], true);
                        @endphp
                        <label class="rv-perm {{ $role['locked'] ? 'is-locked' : '' }}" title="{{ $perm }}">
                            <input type="checkbox" name="permissions[]" value="{{ $perm }}"
                                {{ $checked ? 'checked' : '' }} {{ $role['locked'] ? 'disabled' : '' }}>
                            <span>
                                {{ $desc }}
                                @if (! $role['locked'] && $checked !== $isDefault)
                                    <em class="rv-chip">{{ $checked ? 'ditambah' : 'dicabut' }}</em>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            @endforeach
        </div>
    </form>
@endforeach

<div class="card">
    <div class="card-header"><i class="fas fa-user"></i> Peran pengguna layanan</div>
    <div class="rv-hint" style="margin-bottom:0.8rem;">Peran ini tidak punya izin panel admin. Dipakai untuk membedakan fitur di website dan aplikasi.</div>
    @foreach ($roles as $name => $role)
        @continue($role['staff'])
        <a href="{{ route('admin.users.index', ['tipe' => 'member', 'peran' => $name]) }}" class="rv-role rv-role-{{ $name }} rv-role-link">
            {{ $role['label'] }} &middot; {{ $role['users'] }}
        </a>
    @endforeach
</div>

@endsection