@extends('user.layouts.app')
@section('title', 'Pembelian Market')
@section('page_title', 'Pembelian Market')

@section('content')
    <div class="dash-card">
        @forelse ($orders as $o)
            <div style="display:flex;align-items:center;gap:1rem;padding:0.8rem 0;border-bottom:1px solid rgba(127,127,127,0.18);">
                <i class="fas fa-shopping-bag" style="color:var(--gold);"></i>
                <span style="flex:1;min-width:0;">
                    <strong style="display:block;">{{ $o->product_title }}</strong>
                    <small style="color:var(--text-muted);font-family:monospace;">{{ $o->number }} &middot; {{ $o->product->seller->store_name ?? '-' }} &middot; {{ $o->statusLabel() }}</small>
                </span>
                <strong style="white-space:nowrap;">@rupiah($o->price)</strong>
                @if ($o->status === 'paid' && $o->product)
                    <a href="{{ route('user.market.download', $o) }}" class="btn-primary"><i class="fas fa-download"></i> Unduh</a>
                @elseif ($o->status === 'pending' && $o->product)
                    <form method="POST" action="{{ route('user.market.buy', $o->product) }}">@csrf
                        <button type="submit" class="btn-secondary"><i class="fas fa-qrcode"></i> Bayar</button></form>
                @endif
            </div>
        @empty
            <div style="text-align:center;padding:2rem;color:var(--text-muted);">Belum ada pembelian. <a href="{{ route('market.index') }}">Jelajahi market</a></div>
        @endforelse
        @if ($orders->hasPages()) <div style="margin-top:1rem;">{{ $orders->links('pagination::simple-default') }}</div> @endif
    </div>
@endsection