@extends('user.layouts.app')
@section('title', 'Riwayat Pulsa & Tagihan')
@section('page_title', 'Riwayat Pulsa & Tagihan')

@section('content')
    <div class="dash-card">
        @forelse ($transactions as $tx)
            <a href="{{ route('user.pay.show', $tx) }}"
               style="display:flex;align-items:center;gap:1rem;padding:0.8rem 0;border-bottom:1px solid rgba(127,127,127,0.18);color:inherit;text-decoration:none;">
                <i class="fas fa-mobile-alt" style="color:var(--gold);"></i>
                <span style="flex:1;min-width:0;">
                    <strong style="display:block;">{{ $tx->product_name }}</strong>
                    <small style="color:var(--text-muted);font-family:monospace;">{{ $tx->customer_no }} &middot; {{ $tx->number }} &middot; @wib($tx->created_at, 'd M Y H:i')</small>
                </span>
                <span style="font-weight:700;white-space:nowrap;">@rupiah($tx->sell_price)</span>
                @include('user.pay._badge', ['tx' => $tx])
            </a>
        @empty
            <div style="text-align:center;padding:2rem;color:var(--text-muted);">Belum ada transaksi.
                <a href="{{ route('user.pay.index') }}">Beli sekarang</a></div>
        @endforelse

        @if ($transactions->hasPages())
            <div style="margin-top:1rem;">{{ $transactions->links('pagination::simple-default') }}</div>
        @endif
    </div>
@endsection