@extends('admin.layouts.app')

@section('title', 'Seller')
@section('page_title', 'Rinova Market - Seller')

@section('content')

@unless (\App\Support\Rinova::lineEnabled('market'))
    <div class="alert alert-info" style="margin-bottom:1.2rem;"><i class="fas fa-info-circle"></i>
        <span>Lini Rinova Market masih nonaktif: katalog /market dan pendaftaran seller belum tampil. Aktifkan di Pengaturan &rarr; Lini.</span></div>
@endunless

<div class="rv-kpis">
    <a class="rv-kpi {{ ($counts['pending'] ?? 0) ? 'is-warn' : '' }}" href="{{ route('admin.market.sellers.index', ['status' => 'pending']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-user-clock"></i></span><span class="rv-kpi-label">Menunggu verifikasi</span>
        <strong class="rv-kpi-value">{{ (int) ($counts['pending'] ?? 0) }}</strong><small>seller</small></a>
    <a class="rv-kpi" href="{{ route('admin.market.sellers.index', ['status' => 'approved']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-store"></i></span><span class="rv-kpi-label">Toko aktif</span>
        <strong class="rv-kpi-value">{{ (int) ($counts['approved'] ?? 0) }}</strong><small>seller</small></a>
    <a class="rv-kpi {{ $reviewCount ? 'is-warn' : '' }}" href="{{ route('admin.market.products.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-clipboard-check"></i></span><span class="rv-kpi-label">Produk menunggu review</span>
        <strong class="rv-kpi-value">{{ $reviewCount }}</strong><small>produk</small></a>
</div>

<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header"><i class="fas fa-percentage"></i> Pengaturan market</div>
    <form method="POST" action="{{ route('admin.market.settings') }}" class="rv-filter">
        @csrf @method('PUT')
        <label class="rv-muted">Komisi platform (%)</label>
        <input type="number" name="commission" class="form-control" min="0" max="100" value="{{ $settings['commission'] }}" style="max-width:100px;">
        <label class="rv-muted">Masa tahan saldo (hari)</label>
        <input type="number" name="hold" class="form-control" min="0" max="60" value="{{ $settings['hold'] }}" style="max-width:100px;">
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
    </form>
    <div class="rv-hint">Komisi bisa diatur khusus per seller di halaman detail seller. Masa tahan memberi waktu bila ada komplain / refund.</div>
</div>

<div class="data-section">
    <form method="GET" action="{{ route('admin.market.sellers.index') }}" class="rv-filter" style="margin-bottom:1rem;">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (\App\Models\MarketSeller::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
    </form>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Toko</th><th>Pemilik</th><th style="width:90px;">Produk</th><th style="width:150px;">Status</th><th style="width:50px;"></th></tr></thead>
            <tbody>
                @forelse ($sellers as $s)
                    <tr>
                        <td><strong>{{ $s->store_name }}</strong><div class="rv-muted">daftar @wib($s->created_at, 'd M Y')</div></td>
                        <td>{{ $s->user->name ?? '-' }}<div class="rv-muted">{{ $s->user->email ?? '' }}</div></td>
                        <td>{{ $s->products_count }}</td>
                        <td><span class="status {{ $s->statusClass() }}">{{ $s->statusLabel() }}</span></td>
                        <td><a href="{{ route('admin.market.sellers.show', $s) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-store"></i><p>Belum ada seller.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sellers->hasPages()) <div class="pagination">{{ $sellers->links('pagination::simple-default') }}</div> @endif
</div>

@endsection