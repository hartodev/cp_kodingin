@extends('user.layouts.app')
@section('title', 'Pembayaran ' . $payment->number)
@section('page_title', 'Pembayaran')

@section('content')
    <div style="max-width:560px;">
        <div class="dash-card">
            <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;margin-bottom:1.2rem;">
                <div>
                    <div style="font-weight:700;">{{ $payment->description }}</div>
                    <div style="font-size:0.8rem;color:var(--text-muted);font-family:monospace;">{{ $payment->number }}</div>
                </div>
                @include('partials.payment-badge', ['payment' => $payment])
            </div>

            @include('partials.payment-qr', [
                'payment'   => $payment,
                'statusUrl' => route('user.payments.status', $payment),
                'sandbox'   => ! config('services.midtrans.is_production'),
            ])

            <div style="display:flex;gap:0.8rem;flex-wrap:wrap;margin-top:1.5rem;">
                @if ($payment->purpose === 'market' && $payment->isPaid())
                    <a href="{{ route('user.market.purchases') }}" class="btn-primary"><i class="fas fa-download"></i> Unduh aplikasi</a>
                @endif
                @if ($payment->purpose === 'wallet_topup')
                    <a href="{{ route('user.wallet.index') }}" class="btn-primary"><i class="fas fa-wallet"></i> Lihat saldo</a>
                @endif
                @if ($payment->purpose === 'digital' && $payment->isPaid())
                    <a href="{{ route('user.digital.index') }}" class="btn-primary"><i class="fas fa-download"></i> Unduh produk</a>
                @endif
                @if ($payment->purpose === 'tech_invoice' && $payment->payable_id)
                    <a href="{{ route('user.tech.invoice', $payment->payable_id) }}" class="btn-primary"><i class="fas fa-file-invoice"></i> Lihat invoice</a>
                @endif
                @if ($payment->purpose === 'ppob' && $payment->payable_id)
                    <a href="{{ route('user.pay.show', $payment->payable_id) }}" class="btn-primary"><i class="fas fa-mobile-alt"></i> Status transaksi</a>
                @endif
                @if ($payment->purpose === 'course_order' && $payment->payable_id)
                    @if ($payment->isPaid())
                        <a href="{{ route('user.my-courses') }}" class="btn-primary"><i class="fas fa-play"></i> Mulai belajar</a>
                    @endif
                    <a href="{{ route('user.checkout.show', $payment->payable_id) }}" class="btn-secondary"><i class="fas fa-receipt"></i> Detail order</a>
                @endif
                <a href="{{ route('user.payments.index') }}" class="btn-secondary"><i class="fas fa-list"></i> Riwayat pembayaran</a>
                <a href="{{ route('user.dashboard') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </div>
@endsection