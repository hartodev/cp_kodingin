@php($isEdit = isset($application))

@if ($errors->any())
    <div class="alert alert-error">Periksa kembali isian Anda.</div>
@endif

<div class="form-row">
    <label for="key">Key</label>
    <input type="text" id="key" name="key" value="{{ old('key', $application->key ?? '') }}"
        {{ $isEdit ? 'readonly' : '' }} placeholder="contoh: lms-app">
    <div class="hint">
        {{ $isEdit ? 'Key tidak dapat diubah karena dipakai sebagai pengenal oleh aplikasi Flutter dan Web.' : 'Huruf kecil, angka, - dan _. Tidak bisa diubah setelah dibuat.' }}
    </div>
    @error('key')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="name">Nama Aplikasi</label>
    <input type="text" id="name" name="name" value="{{ old('name', $application->name ?? '') }}">
    @error('name')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="mobile_name">Nama Mobile</label>
    <input type="text" id="mobile_name" name="mobile_name"
        value="{{ old('mobile_name', $application->mobile_name ?? '') }}">
    <div class="hint">Kosongkan untuk memakai Nama Aplikasi.</div>
    @error('mobile_name')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="web_name">Nama Web</label>
    <input type="text" id="web_name" name="web_name" value="{{ old('web_name', $application->web_name ?? '') }}">
    <div class="hint">Kosongkan untuk memakai Nama Aplikasi.</div>
    @error('web_name')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="short_name">Nama Singkat</label>
    <input type="text" id="short_name" name="short_name"
        value="{{ old('short_name', $application->short_name ?? '') }}">
    @error('short_name')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="tagline">Tagline</label>
    <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $application->tagline ?? '') }}">
    @error('tagline')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="description">Deskripsi</label>
    <textarea id="description" name="description" rows="4">{{ old('description', $application->description ?? '') }}</textarea>
    @error('description')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="app_version">Versi Aplikasi</label>
    <input type="text" id="app_version" name="app_version"
        value="{{ old('app_version', $application->app_version ?? '1.0.0') }}">
    @error('app_version')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="status">Status</label>
    @php($currentStatus = old('status', isset($application) ? $application->status->value : 'active'))
    <select id="status" name="status">
        <option value="active" @selected($currentStatus === 'active')>Active</option>
        <option value="inactive" @selected($currentStatus === 'inactive')>Inactive</option>
    </select>
    @error('status')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<button class="btn" type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Aplikasi' }}</button>
<a class="btn btn-gray" href="{{ route('admin.applications.index') }}">Batal</a>
