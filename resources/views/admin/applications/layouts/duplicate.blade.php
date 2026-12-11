@extends('admin.layouts.app')

@section('title', 'Duplikat Layout')

@section('content')
    <div class="card">
        <h1>Duplikat: {{ $layout->name }} <code>{{ $layout->page_key }}</code>
            <span class="badge badge-active">{{ ucfirst($layout->platform->value) }}</span>
        </h1>

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">Periksa kembali isian Anda.</div>
        @endif

        <form method="POST" action="{{ route('admin.applications.layouts.duplicate.store', [$application, $layout]) }}">
            @csrf

            <div class="form-row">
                <label for="page_key">Page Key Baru</label>
                <input type="text" id="page_key" name="page_key"
                    value="{{ old('page_key', $layout->page_key . '-salinan') }}">
                <div class="hint">Huruf kecil, angka, - dan _. Unik per platform.</div>
                @error('page_key')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="name">Nama Baru</label>
                <input type="text" id="name" name="name" value="{{ old('name', $layout->name . ' (Salinan)') }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="hint" style="margin-bottom:14px">Salinan dibuat sebagai <strong>draft v1</strong> dengan isi dari
                versi terakhir layout sumber.</div>

            <button class="btn" type="submit">Duplikat</button>
            <a class="btn btn-gray" href="{{ route('admin.applications.layouts.index', $application) }}">Batal</a>
        </form>
    </div>
@endsection
