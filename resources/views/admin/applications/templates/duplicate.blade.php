@extends('admin.layouts.app')

@section('title', 'Duplikat Template')

@section('content')
    <div class="card">
        <h1>Duplikat: {{ $template->name }} <code>{{ $template->key }}</code>
            <span class="badge badge-active">{{ ucfirst($template->platform->value) }}</span>
        </h1>

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">Periksa kembali isian Anda.</div>
        @endif

        <form method="POST"
            action="{{ route('admin.applications.templates.duplicate.store', ['application' => $application, 'template' => $template]) }}">
            @csrf

            <div class="form-row">
                <label for="key">Key Baru</label>
                <input type="text" id="key" name="key" value="{{ old('key', $template->key . '-salinan') }}">
                <div class="hint">Huruf kecil, angka, - dan _. Unik per platform.</div>
                @error('key')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="name">Nama Baru</label>
                <input type="text" id="name" name="name"
                    value="{{ old('name', $template->name . ' (Salinan)') }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="hint" style="margin-bottom:14px">Salinan dibuat sebagai <strong>draft v1</strong> milik aplikasi
                ini, dengan isi dari versi terakhir sumbernya.</div>

            <button class="btn" type="submit">Duplikat</button>
            <a class="btn btn-gray" href="{{ route('admin.applications.templates.index', $application) }}">Batal</a>
        </form>
    </div>
@endsection
