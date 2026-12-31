@extends('user.layouts.app')
@section('title', $product->exists ? 'Ubah ' . $product->title : 'Produk baru')
@section('page_title', $product->exists ? 'Ubah Produk' : 'Produk Baru')

@section('content')
    <div style="max-width:760px;">
        @if ($product->exists && $product->status === 'approved')
            <div class="alert alert-info" style="margin-bottom:1rem;"><i class="fas fa-info-circle"></i> <span>Produk sedang tayang. Perubahan akan direview ulang oleh admin.</span></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
        @endif
        <form method="POST" enctype="multipart/form-data"
            action="{{ $product->exists ? route('user.market.seller.products.update', $product) : route('user.market.seller.products.store') }}" class="dash-card">
            @csrf
            @if ($product->exists) @method('PUT') @endif
            <div class="form-group"><label class="form-label">Judul *</label>
                <input type="text" name="title" class="form-control" required maxlength="191" value="{{ old('title', $product->title) }}"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.8rem;">
                <div class="form-group"><label class="form-label">Kategori</label>
                    <select name="category" class="form-control">
                        @foreach (\App\Models\MarketProduct::CATEGORIES as $k => $v)
                            <option value="{{ $k }}" {{ old('category', $product->category) === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select></div>
                <div class="form-group"><label class="form-label">Harga (Rp) *</label>
                    <input type="number" name="price" class="form-control" min="1000" step="500" required value="{{ old('price', $product->price) }}"></div>
                <div class="form-group"><label class="form-label">Versi</label>
                    <input type="text" name="version" class="form-control" maxlength="30" value="{{ old('version', $product->version) }}"></div>
            </div>
            <div class="form-group"><label class="form-label">Ringkasan</label>
                <input type="text" name="summary" class="form-control" maxlength="255" value="{{ old('summary', $product->summary) }}"></div>
            <div class="form-group"><label class="form-label">Deskripsi (fitur, cara instal, kebutuhan server)</label>
                <textarea name="description" class="form-control" rows="8">{{ old('description', $product->description) }}</textarea></div>
            <div class="form-group"><label class="form-label">Link demo</label>
                <input type="url" name="demo_url" class="form-control" maxlength="255" value="{{ old('demo_url', $product->demo_url) }}" placeholder="https://"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.8rem;">
                <div class="form-group"><label class="form-label">Cover (maks 2 MB)</label>
                    <input type="file" name="cover" class="form-control" accept="image/*"></div>
                <div class="form-group"><label class="form-label">File aplikasi (zip/rar/7z, maks 100 MB)</label>
                    @if ($product->file_name) <small style="display:block;color:var(--text-muted);">Sekarang: {{ $product->file_name }} ({{ $product->sizeLabel() }})</small> @endif
                    <input type="file" name="file" class="form-control"></div>
            </div>
            <div style="display:flex;gap:0.8rem;flex-wrap:wrap;margin-top:0.5rem;">
                <button type="submit" name="submit" value="1" class="btn-primary"><i class="fas fa-paper-plane"></i> Simpan &amp; ajukan review</button>
                <button type="submit" class="btn-secondary"><i class="fas fa-save"></i> Simpan draft</button>
                <a href="{{ route('user.market.seller') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection