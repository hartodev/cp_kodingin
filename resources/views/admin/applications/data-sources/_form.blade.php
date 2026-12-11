@php($isEdit = isset($dataSource))
@php($endpoints = \App\Support\DataEndpointRegistry::all())

@if ($errors->any())
    <div class="alert alert-error">Periksa kembali isian Anda.</div>
@endif

<div class="form-row">
    <label for="key">Key</label>
    <input type="text" id="key" name="key" value="{{ old('key', $dataSource->key ?? '') }}"
        {{ $isEdit ? 'readonly' : '' }} placeholder="contoh: daftar-kursus">
    <div class="hint">
        {{ $isEdit ? 'Key tidak dapat diubah karena dirujuk oleh layout.' : 'Huruf kecil, angka, - dan _. Dirujuk oleh komponen, jadi tidak bisa diubah setelah dibuat.' }}
    </div>
    @error('key')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="name">Nama</label>
    <input type="text" id="name" name="name" value="{{ old('name', $dataSource->name ?? '') }}">
    @error('name')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="endpoint">Endpoint</label>
    <input type="text" id="endpoint" name="endpoint" list="endpoint-list"
        value="{{ old('endpoint', $dataSource->endpoint ?? '') }}" placeholder="/api/v1/data/courses"
        autocomplete="off">
    <datalist id="endpoint-list">
        @foreach ($endpoints as $ep)
            <option value="{{ $ep['path'] }}">{{ $ep['method'] }} - {{ $ep['description'] }}</option>
        @endforeach
    </datalist>
    <div class="hint">Pilih dari daftar endpoint yang tersedia di server.</div>
    @error('endpoint')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="method">Metode</label>
    @php($curMethod = old('method', $dataSource->method ?? 'GET'))
    <select id="method" name="method">
        <option value="GET" @selected($curMethod === 'GET')>GET (mengambil data)</option>
        <option value="POST" @selected($curMethod === 'POST')>POST (hanya untuk komponen Form)</option>
    </select>
    @error('method')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="params">Parameter yang diizinkan (opsional)</label>
    <textarea id="params" name="params" rows="4" placeholder="limit:integer&#10;status:string">{{ old('params', $paramsText ?? '') }}</textarea>
    <div class="hint">Satu parameter per baris, format <code>nama:tipe</code> (tipe: integer, string, boolean).
        Maksimal 10.</div>
    @error('params')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

@if ($isEdit)
    <div class="form-row">
        <label>Login</label>
        <div>{{ $dataSource->requires_auth ? 'Wajib login' : 'Publik' }}</div>
        <div class="hint">Ditentukan otomatis oleh endpoint.</div>
    </div>
@else
    <div class="hint" style="margin-bottom:14px">Status login (publik atau wajib login) ditentukan otomatis oleh
        endpoint yang dipilih.</div>
@endif

<div class="form-row">
    <label for="cache_ttl">Cache (detik, kosong atau 0 = tanpa cache)</label>
    <input type="text" id="cache_ttl" name="cache_ttl" value="{{ old('cache_ttl', $dataSource->cache_ttl ?? '') }}">
    <div class="hint">Maksimal 86400 (24 jam). Tidak berlaku untuk metode POST.</div>
    @error('cache_ttl')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<div class="form-row">
    <label for="status">Status</label>
    @php($curStatus = old('status', isset($dataSource) ? $dataSource->status->value : 'active'))
    <select id="status" name="status">
        <option value="active" @selected($curStatus === 'active')>Active</option>
        <option value="inactive" @selected($curStatus === 'inactive')>Inactive</option>
    </select>
    @error('status')
        <div class="err">{{ $message }}</div>
    @enderror
</div>

<button class="btn" type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Data Source' }}</button>
<a class="btn btn-gray" href="{{ route('admin.applications.data-sources.index', $application) }}">Batal</a>
