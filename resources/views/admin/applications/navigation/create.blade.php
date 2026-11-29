@extends('admin.layouts.app')

@section('title', 'Tambah Menu')

@section('content')
    <div class="card">
        <h1>Tambah Menu: {{ $application->name }}</h1>

        @if ($errors->any())
            <div class="alert alert-error">Periksa kembali isian Anda.</div>
        @endif

        @if (count($available) === 0)
            <div class="alert alert-error">Semua jenis menu sudah dibuat untuk aplikasi ini.</div>
            <a class="btn btn-gray" href="{{ route('admin.applications.navigation.index', $application) }}">Kembali</a>
        @else
            <form method="POST" action="{{ route('admin.applications.navigation.store', $application) }}">
                @csrf

                <div class="form-row">
                    <label for="key">Jenis Menu</label>
                    <select id="key" name="key">
                        @foreach ($available as $key => $def)
                            <option value="{{ $key }}" @selected(old('key') === $key)>
                                {{ $def['label'] }} (platform {{ $def['platform'] }}, maks. {{ $def['max_items'] }} item)
                            </option>
                        @endforeach
                    </select>
                    <div class="hint">Platform ditentukan oleh jenis menu. Satu jenis menu hanya sekali per aplikasi.
                    </div>
                    @error('key')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="name">Nama Menu</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}">
                    @error('name')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                    </select>
                    @error('status')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="hint" style="margin-bottom:14px">Menu dibuat dengan item awal (Beranda dan Profil), lalu Anda
                    sesuaikan di halaman berikutnya.</div>

                <button class="btn" type="submit">Buat Menu</button>
                <a class="btn btn-gray" href="{{ route('admin.applications.navigation.index', $application) }}">Batal</a>
            </form>
        @endif
    </div>
@endsection
