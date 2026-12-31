@extends('admin.layouts.app')

@section('title', 'Produk Digital')
@section('page_title', 'Rinova Digital - Produk')

@section('content')

@unless (\App\Support\Rinova::lineEnabled('digital'))
    <div class="alert alert-info" style="margin-bottom:1.2rem;"><i class="fas fa-info-circle"></i>
        <span>Lini Rinova Digital masih nonaktif, katalog /digital belum tampil. Aktifkan di Pengaturan &rarr; Lini.</span></div>
@endunless

<div class="rv-kpis">
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-box-open"></i></span><span class="rv-kpi-label">Produk dijual</span>
        <strong class="rv-kpi-value">{{ $summary['active'] }}</strong><small>aktif</small></div>
    <a class="rv-kpi" href="{{ route('admin.digital.orders.index', ['status' => 'paid']) }}"><span class="rv-kpi-icon"><i class="fas fa-wallet"></i></span><span class="rv-kpi-label">Penjualan 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['sales'])</strong><small>{{ $summary['orders'] }} order</small></a>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.digital.products.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari judul..." value="{{ $q }}">
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Cari</button>
        <a href="{{ route('admin.digital.products.create') }}" class="btn-primary rv-push-right"><i class="fas fa-plus"></i> Produk baru</a>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th>Produk</th><th style="width:130px;">Harga</th><th style="width:130px;">Terjual / unduh</th><th style="width:110px;">Status</th><th style="width:50px;"></th></tr></thead>
            <tbody>
                @forelse ($products as $p)
                    <tr>
                        <td><strong>{{ $p->title }}</strong><div class="rv-muted">{{ $p->categoryLabel() }} &middot; {{ $p->file_name ?: 'belum ada file' }} ({{ $p->sizeLabel() }})</div></td>
                        <td><strong>{{ $p->priceLabel() }}</strong></td>
                        <td>{{ $p->sales_count }} / {{ $p->downloads_count }}</td>
                        <td><span class="status {{ $p->status === 'active' ? 'verified' : ($p->status === 'draft' ? 'pending' : 'inactive') }}">{{ \App\Models\DigitalProduct::STATUSES[$p->status] ?? $p->status }}</span></td>
                        <td><a href="{{ route('admin.digital.products.edit', $p) }}" class="action-btn" title="Ubah"><i class="fas fa-edit"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-box-open"></i><p>Belum ada produk digital.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages()) <div class="pagination">{{ $products->links('pagination::simple-default') }}</div> @endif
</div>

@endsection