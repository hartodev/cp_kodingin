@extends('user.layouts.app')
@section('title', 'Riwayat Pembayaran')
@section('page_title', 'Riwayat Pembayaran')

@section('content')
    <div class="dash-card">
        @forelse ($payments as $payment)
            <a href="{{ route('user.payments.show', $payment) }}"
               style="display:flex;align-items:center;gap:1rem;padding:0.8rem 0;border-bottom:1px solid rgba(127,127,127,0.18);color:inherit;text-decoration:none;">
                <i class="fas fa-qrcode" style="color:var(--gold);"></i>
                <span style="flex:1;min-width:0;">
                    <strong style="display:block;">{{ $payment->description }}</strong>
                    <small style="color:var(--text-muted);font-family:monospace;">{{ $payment->number }} &middot; @wib($payment->created_at, 'd M Y H:i')</small>
                </span>
                <span style="font-weight:700;white-space:nowrap;">@rupiah($payment->total())</span>
                @include('partials.payment-badge', ['payment' => $payment])
            </a>
        @empty
            <div style="text-align:center;padding:2rem;color:var(--text-muted);">
                <i class="fas fa-receipt" style="font-size:2rem;display:block;margin-bottom:0.6rem;"></i>
                Belum ada pembayaran.
            </div>
        @endforelse

        @if ($payments->hasPages())
            <div style="margin-top:1rem;">{{ $payments->links('pagination::simple-default') }}</div>
        @endif
    </div>
@endsection