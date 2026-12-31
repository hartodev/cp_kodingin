@extends('admin.layouts.app')

@section('title', $product->exists ? 'Ubah ' . $product->title : 'Produk digital baru')
@section('page_title', $product->exists ? 'Ubah Produk Digital' : 'Produk Digital Baru')

@section('content')

<form method="POST" action="{{ $product->exists ? route('admin.digital.products.update', $product) : route('admin.digital.products.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    @if ($errors->any())
        <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
    @endif

    <div class="rv-two">
        <div class="card">
            <div class="card-header"><i class="fas fa-box-open"></i> Produk</div>
            <div class="form-group"><label class="form-label">Judul <span style="color:#EF4444;">*</span></label>
                <input type="text" name="title" class="form-control" required maxlength="191" value="{{ old('title', $product->title) }}"></div>
            <div class="form-group"><label class="form-label">Ringkasan</label>
                <input type="text" name="summary" class="form-control" maxlength="255" value="{{ old('summary', $product->summary) }}"></div>
            <div class="form-group" style="margin-bottom:0;"><label class="form-label">Deskripsi</label>
                <textarea name="description" class="form-control" rows="8">{{ old('description', $product->description) }}</textarea></div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><i class="fas fa-cog"></i> Penjualan</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group"><label class="form-label">Kategori</label>
                        <select name="category" class="form-control">
                            @foreach (\App\Models\DigitalProduct::CATEGORIES as $k => $v)
                                <option value="{{ $k }}" {{ old('category', $product->category) === $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select></div>
                    <div class="form-group"><label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            @foreach (\App\Models\DigitalProduct::STATUSES as $k => $v)
                                <option value="{{ $k }}" {{ old('status', $product->status) === $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select></div>
                    <div class="form-group"><label class="form-label">Harga (Rp)</label>
                        <input type="number" name="price" class="form-control" min="0" step="500" required value="{{ old('price', $product->price ?? 0) }}">
                        <div class="rv-hint">0 = gratis (pengguna tetap harus masuk).</div></div>
                    <div class="form-group"><label class="form-label">Versi</label>
                        <input type="text" name="version" class="form-control" maxlength="30" value="{{ old('version', $product->version) }}" placeholder="1.0"></div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><i class="fas fa-upload"></i> File</div>
                <div class="form-group"><label class="form-label">Cover (jpg/png/webp, maks 2 MB)</label>
                    @if ($product->coverUrl()) <img src="{{ $product->coverUrl() }}" alt="" style="width:100%;border-radius:10px;margin-bottom:0.5rem;"> @endif
                    <input type="file" name="cover" class="form-control" accept="image/*"></div>
                <div class="form-group" style="margin-bottom:0;"><label class="form-label">File produk (maks 100 MB)</label>
                    @if ($product->file_name) <div class="rv-muted" style="margin-bottom:0.4rem;">Sekarang: {{ $product->file_name }} ({{ $product->sizeLabel() }})</div> @endif
                    <input type="file" name="file" class="form-control">
                    <div class="rv-hint">Disimpan privat, hanya pembeli yang bisa mengunduh. Batas upload juga mengikuti upload_max_filesize PHP server.</div></div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:1rem;margin-top:0.5rem;">
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
        <a href="{{ route('admin.digital.products.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Kembali</a>
        @if ($product->exists && $product->status === 'active')
            <a href="{{ route('digital.show', $product) }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fas fa-external-link-alt"></i> Lihat halaman</a>
        @endif
    </div>
</form>

@endsection