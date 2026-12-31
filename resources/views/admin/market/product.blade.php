@extends('admin.layouts.app')

@section('title', 'Review ' . $product->title)
@section('page_title', 'Review Produk Market')

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.market.products.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-box"></i> {{ $product->title }} <span class="status {{ $product->statusClass() }}" style="margin-left:auto;">{{ $product->statusLabel() }}</span></div>
        @if ($product->coverUrl()) <img src="{{ $product->coverUrl() }}" alt="" style="width:100%;border-radius:10px;margin-bottom:0.8rem;"> @endif
        <table class="rv-kv">
            <tr><th>Toko</th><td><a href="{{ route('admin.market.sellers.show', $product->seller) }}">{{ $product->seller->store_name }}</a> <span class="rv-muted">{{ $product->seller->statusLabel() }}</span></td></tr>
            <tr><th>Kategori</th><td>{{ $product->categoryLabel() }}</td></tr>
            <tr><th>Harga</th><td><strong>@rupiah($product->price)</strong> <span class="rv-muted">komisi {{ \App\Services\Market\MarketService::commissionPercent($product->seller) }}%</span></td></tr>
            <tr><th>Versi</th><td>{{ $product->version ?: '-' }}</td></tr>
            <tr><th>Demo</th><td>@if ($product->demo_url) <a href="{{ $product->demo_url }}" target="_blank" rel="noopener nofollow">{{ $product->demo_url }}</a> @else - @endif</td></tr>
            <tr><th>File</th><td>@if ($product->file_path) <a href="{{ route('admin.market.products.file', $product) }}">{{ $product->file_name }}</a> ({{ $product->sizeLabel() }}) @else <span class="rv-muted">belum ada</span> @endif</td></tr>
            <tr><th>Ringkasan</th><td>{{ $product->summary ?: '-' }}</td></tr>
        </table>
        <div style="white-space:pre-line;margin-top:0.8rem;">{{ $product->description }}</div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-clipboard-check"></i> Keputusan</div>
        <p class="rv-muted">Unduh dan periksa file: pastikan tidak ada malware, lisensi jelas, dan deskripsi sesuai isi.</p>
        <form method="POST" action="{{ route('admin.market.products.review', $product) }}">
            @csrf
            <div class="form-group"><label class="form-label">Catatan untuk seller (wajib bila ditolak)</label>
                <textarea name="review_note" class="form-control" rows="3" maxlength="255">{{ old('review_note', $product->review_note) }}</textarea></div>
            <div style="display:flex;gap:0.6rem;">
                <button type="submit" name="decision" value="approve" class="btn-primary"><i class="fas fa-check"></i> Tayangkan</button>
                <button type="submit" name="decision" value="reject" class="btn-secondary"><i class="fas fa-times"></i> Tolak</button>
            </div>
        </form>
        @if ($product->reviewed_at)
            <div class="rv-hint">Review terakhir @wib($product->reviewed_at, 'd M Y H:i') WIB.</div>
        @endif
    </div>
</div>

@endsection