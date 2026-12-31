@extends('admin.layouts.app')

@php
    $isNew = ! $user->exists;
    $title = $isNew ? 'Tambah pengguna' : 'Ubah ' . $user->name;
    $staffRoles = collect($assignable)->filter(fn ($r) => $r['staff']);
    $serviceRoles = collect($assignable)->reject(fn ($r) => $r['staff']);
    $fixedRoles = $isNew ? [] : array_diff($user->getRoleNames()->all(), array_keys($assignable));
@endphp

@section('title', $title)
@section('page_title', $isNew ? 'Tambah Pengguna' : 'Ubah Pengguna')

@section('content')

<form method="POST" action="{{ $isNew ? route('admin.users.store') : route('admin.users.update', $user) }}" class="rv-narrow-lg">
    @csrf
    @unless ($isNew) @method('PUT') @endunless

    <div class="rv-two">
        <div>
            <div class="card">
                <div class="card-header"><i class="fas fa-user"></i> Data akun</div>

                <div class="form-group">
                    <label class="form-label">Nama <span class="rv-req">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $user->name) }}" maxlength="255" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Email <span class="rv-req">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="off">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Headline</label>
                    <input type="text" name="headline" class="form-control @error('headline') is-invalid @enderror"
                        value="{{ old('headline', $user->headline) }}" maxlength="255">
                    @error('headline') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Bio</label>
                    <textarea name="bio" class="form-control @error('bio') is-invalid @enderror" rows="3" maxlength="2000">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <i class="fas fa-lock"></i> {{ $isNew ? 'Password' : 'Ganti password' }}
                    @unless ($isNew) <span class="rv-muted">(kosongkan kalau tidak diganti)</span> @endunless
                </div>
                <div class="rv-two rv-two-tight">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Password {!! $isNew ? '<span class="rv-req">*</span>' : 'baru' !!}</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                            minlength="8" autocomplete="new-password" {{ $isNew ? 'required' : '' }}>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="rv-hint">Minimal 8 karakter.</div>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Ulangi password</label>
                        <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-user-tag"></i> Peran</div>
            @error('roles') <div class="alert alert-danger rv-alert-stay">{{ $message }}</div> @enderror
            @error('roles.*') <div class="alert alert-danger rv-alert-stay">{{ $message }}</div> @enderror

            @if ($staffRoles->isNotEmpty())
                <div class="rv-role-group">Staf back-office <span class="rv-muted">(bisa masuk /admin)</span></div>
                @foreach ($staffRoles as $name => $def)
                    <label class="rv-role-option">
                        <input type="checkbox" name="roles[]" value="{{ $name }}" {{ in_array($name, $selectedRoles, true) ? 'checked' : '' }}>
                        <span>
                            <strong>{{ $def['label'] }}</strong>
                            <small>
                                @if ($name === 'superadmin') Semua izin, termasuk mengatur peran.
                                @elseif ($name === 'admin') Mengelola konten, kursus, pengguna, dan pengaturan.
                                @elseif ($name === 'keuangan') Pembayaran, laporan keuangan, dan order.
                                @endif
                            </small>
                        </span>
                    </label>
                @endforeach
            @else
                <div class="rv-hint" style="margin-bottom:1rem;">Kamu tidak punya izin <code>peran.kelola</code>, jadi peran staf tidak bisa diatur dari sini.</div>
            @endif

            <div class="rv-role-group">Pengguna layanan</div>
            @foreach ($serviceRoles as $name => $def)
                <label class="rv-role-option">
                    <input type="checkbox" name="roles[]" value="{{ $name }}" {{ in_array($name, $selectedRoles, true) ? 'checked' : '' }}>
                    <span><strong>{{ $def['label'] }}</strong></span>
                </label>
            @endforeach

            @if ($fixedRoles)
                <div class="rv-hint" style="margin-top:1rem;">
                    Peran yang tidak bisa kamu ubah dan tetap dipertahankan:
                    @foreach ($fixedRoles as $r) <span class="rv-role rv-role-{{ $r }}">{{ \App\Support\RinovaRoles::label($r) }}</span> @endforeach
                </div>
            @endif

            <div class="rv-hint" style="margin-top:1rem;">
                Akun dengan peran staf otomatis menjadi jenis <strong>admin</strong> dan bisa login ke panel ini.
                Tanpa peran staf, akun menjadi jenis <strong>user</strong> dan hanya bisa login ke website dan aplikasi.
            </div>
        </div>
    </div>

    <div class="rv-savebar">
        <a href="{{ $isNew ? route('admin.users.index') : route('admin.users.show', $user) }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Batal</a>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> {{ $isNew ? 'Buat akun' : 'Simpan perubahan' }}</button>
    </div>
</form>

@endsection