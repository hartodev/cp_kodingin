@extends('admin.layouts.app')

@section('title', 'Order Market')
@section('page_title', 'Rinova Market - Order')

@section('content')

<div class="rv-kpis">
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-shopping-bag"></i></span><span class="rv-kpi-label">Transaksi 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['gmv'])</strong><small>{{ $summary['count'] }} order</small></div>
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-coins"></i></span><span class="rv-kpi-label">Komisi 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['commission'])</strong><small>pendapatan platform</small></div>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.market.orders.index') }}" class="rv-filter">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (\App\Models\MarketOrder::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th style="width:150px;">Nomor</th><th>Produk / toko</th><th>Pembeli</th><th style="width:120px;">Harga</th><th style="width:120px;">Komisi</th><th style="width:120px;">Status</th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td><strong class="rv-mono">{{ $o->number }}</strong><div class="rv-muted">@wib($o->created_at, 'd M Y H:i')</div></td>
                        <td>{{ $o->product_title }}<div class="rv-muted">{{ $o->seller->store_name ?? '-' }}</div></td>
                        <td>{{ $o->user->name ?? '-' }}<div class="rv-muted">{{ $o->user->email ?? '' }}</div></td>
                        <td>@rupiah($o->price)</td>
                        <td>@rupiah($o->commission_amount) <span class="rv-muted">{{ $o->commission_percent }}%</span></td>
                        <td><span class="status {{ $o->statusClass() }}">{{ $o->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-shopping-bag"></i><p>Belum ada order.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($orders->hasPages()) <div class="pagination">{{ $orders->links('pagination::simple-default') }}</div> @endif
</div>

@endsection