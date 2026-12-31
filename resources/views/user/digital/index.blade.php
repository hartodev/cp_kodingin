@extends('user.layouts.app')
@section('title', 'Produk Digital Saya')
@section('page_title', 'Produk Digital Saya')

@section('content')
    <div class="dash-card">
        @forelse ($orders as $o)
            <div style="display:flex;align-items:center;gap:1rem;padding:0.8rem 0;border-bottom:1px solid rgba(127,127,127,0.18);">
                <i class="fas fa-box-open" style="color:var(--gold);"></i>
                <span style="flex:1;min-width:0;">
                    <strong style="display:block;">{{ $o->product_title }}</strong>
                    <small style="color:var(--text-muted);font-family:monospace;">{{ $o->number }} &middot; {{ $o->statusLabel() }}
                        @if ($o->downloads) &middot; diunduh {{ $o->downloads }}x @endif</small>
                </span>
                @if ($o->status === 'paid' && $o->product)
                    <a href="{{ route('user.digital.download', $o) }}" class="btn-primary"><i class="fas fa-download"></i> Unduh</a>
                @elseif ($o->status === 'pending' && $o->product)
                    <form method="POST" action="{{ route('user.digital.buy', $o->product) }}">@csrf
                        <button type="submit" class="btn-secondary"><i class="fas fa-qrcode"></i> Bayar</button></form>
                @endif
            </div>
        @empty
            <div style="text-align:center;padding:2rem;color:var(--text-muted);">Belum ada produk. <a href="{{ route('digital.index') }}">Lihat katalog</a></div>
        @endforelse
        @if ($orders->hasPages())
            <div style="margin-top:1rem;">{{ $orders->links('pagination::simple-default') }}</div>
        @endif
    </div>
@endsection