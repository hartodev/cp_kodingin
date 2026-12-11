@extends('admin.layouts.app')

@section('title', 'Tambah Layout')

@section('content')
    <div class="card">
        <h1>Tambah Layout: {{ $application->name }}</h1>

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">Periksa kembali isian Anda.</div>
        @endif

        <form method="POST" action="{{ route('admin.applications.layouts.store', $application) }}">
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
                <label for="page_key">Page Key</label>
                <input type="text" id="page_key" name="page_key" value="{{ old('page_key') }}"
                    placeholder="contoh: home">
                <div class="hint">Huruf kecil, angka, - dan _. Sama dengan page key yang dipakai menu navigasi dan tombol.
                    Tidak dapat diubah setelah dibuat.</div>
                @error('page_key')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="name">Nama Layout</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="source">Mulai dari</label>
                <select id="source" name="source">
                    <option value="">Halaman kosong</option>
                    @foreach ($sources as $s)
                        <option value="{{ $s['value'] }}" data-platform="{{ $s['platform'] }}"
                            @selected(old('source') === $s['value'])>
                            [{{ $s['platform'] }}] {{ $s['label'] }}
                        </option>
                    @endforeach
                </select>
                <div class="hint">Salin satu halaman dari template. Hanya template dengan platform yang sama yang dipakai.
                </div>
                @error('source')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <button class="btn" type="submit">Buat Layout</button>
            <a class="btn btn-gray" href="{{ route('admin.applications.layouts.index', $application) }}">Batal</a>
        </form>
    </div>

    <script>
        (function() {
            var platform = document.getElementById('platform');
            var source = document.getElementById('source');

            function filter() {
                Array.prototype.forEach.call(source.options, function(o) {
                    var p = o.getAttribute('data-platform');
                    var show = !p || p === platform.value;
                    o.hidden = !show;
                    o.disabled = !show;
                });
                if (source.selectedOptions.length && source.selectedOptions[0].disabled) {
                    source.value = '';
                }
            }

            platform.addEventListener('change', filter);
            filter();
        })();
    </script>
@endsection
