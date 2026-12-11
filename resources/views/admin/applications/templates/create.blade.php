@extends('admin.layouts.app')

@section('title', 'Template Kosong')

@section('content')
    <div class="card">
        <h1>Template Kosong: {{ $application->name }}</h1>

        @if ($errors->any())
            <div class="alert alert-error">Periksa kembali isian Anda.</div>
        @endif

        <form method="POST" action="{{ route('admin.applications.templates.store', $application) }}">
            @csrf

            <div class="form-row">
                <label for="platform">Platform</label>
                <select id="platform" name="platform">
                    <option value="mobile" @selected(old('platform') === 'mobile')>Mobile</option>
                    <option value="web" @selected(old('platform') === 'web')>Web</option>
                </select>
                @error('platform')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="key">Key</label>
                <input type="text" id="key" name="key" value="{{ old('key') }}"
                    placeholder="contoh: dashboard-biru">
                <div class="hint">Huruf kecil, angka, - dan _. Unik per platform. Tidak dapat diubah setelah dibuat.</div>
                @error('key')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="name">Nama Template</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="description">Deskripsi (opsional)</label>
                <textarea id="description" name="description" rows="3">{{ old('description') }}</textarea>
                @error('description')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="hint" style="margin-bottom:14px">
                Template baru dibuat dengan satu halaman <code>home</code> berisi satu teks. Untuk memulai dari contoh yang
                lebih lengkap,
                gunakan Duplikat dari template sistem.
            </div>

            <button class="btn" type="submit">Buat Template</button>
            <a class="btn btn-gray" href="{{ route('admin.applications.templates.index', $application) }}">Batal</a>
        </form>
    </div>
@endsection
