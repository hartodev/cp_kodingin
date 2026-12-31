@extends('admin.layouts.app')

@section('title', 'Order Digital')
@section('page_title', 'Rinova Digital - Order')

@section('content')

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.digital.orders.index') }}" class="rv-filter">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (\App\Models\DigitalOrder::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th style="width:150px;">Nomor</th><th>Produk</th><th>Pembeli</th><th style="width:120px;">Harga</th><th style="width:90px;">Unduh</th><th style="width:130px;">Status</th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td><strong class="rv-mono">{{ $o->number }}</strong><div class="rv-muted">@wib($o->created_at, 'd M Y H:i')</div></td>
                        <td>{{ $o->product_title }}</td>
                        <td><strong>{{ $o->user->name ?? '-' }}</strong><div class="rv-muted">{{ $o->user->email ?? '' }}</div></td>
                        <td>@rupiah($o->price)</td>
                        <td>{{ $o->downloads }}x</td>
                        <td><span class="status {{ $o->statusClass() }}">{{ $o->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-receipt"></i><p>Belum ada order.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($orders->hasPages()) <div class="pagination">{{ $orders->links('pagination::simple-default') }}</div> @endif
</div>

@endsection