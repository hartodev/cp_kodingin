@extends('admin.layouts.app')

@section('title', 'Produk Market')
@section('page_title', 'Rinova Market - Produk')

@section('content')

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.market.products.index') }}" class="rv-filter">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua status</option>
            @foreach (\App\Models\MarketProduct::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th>Produk</th><th>Toko</th><th style="width:120px;">Harga</th><th style="width:140px;">Status</th><th style="width:50px;"></th></tr></thead>
            <tbody>
                @forelse ($products as $p)
                    <tr>
                        <td><strong>{{ $p->title }}</strong><div class="rv-muted">{{ $p->categoryLabel() }} &middot; diubah @wib($p->updated_at, 'd M Y H:i')</div></td>
                        <td>{{ $p->seller->store_name ?? '-' }}</td>
                        <td>@rupiah($p->price)</td>
                        <td><span class="status {{ $p->statusClass() }}">{{ $p->statusLabel() }}</span></td>
                        <td><a href="{{ route('admin.market.products.show', $p) }}" class="action-btn" title="Review"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-clipboard-check"></i><p>Tidak ada produk dengan status ini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages()) <div class="pagination">{{ $products->links('pagination::simple-default') }}</div> @endif
</div>

@endsection