@extends('admin.layouts.app')

@section('title', 'Tambah Tema')

@section('content')
    <div class="card">
        <h1>Tambah Tema: {{ $application->name }}</h1>

        @if ($errors->any())
            <div class="alert alert-error">Periksa kembali isian Anda.</div>
        @endif

        <form method="POST" action="{{ route('admin.applications.themes.store', $application) }}">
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
                    placeholder="contoh: tema-utama">
                <div class="hint">Huruf kecil, angka, - dan _. Unik per platform. Tidak dapat diubah setelah dibuat.</div>
                @error('key')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="name">Nama Tema</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="hint" style="margin-bottom:14px">Tema baru dibuat dengan token default, lalu Anda atur di halaman
                berikutnya.</div>

            <button class="btn" type="submit">Buat Tema</button>
            <a class="btn btn-gray" href="{{ route('admin.applications.themes.index', $application) }}">Batal</a>
        </form>
    </div>
@endsection
