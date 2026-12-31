@extends('admin.layouts.app')

@section('title', 'Pembayaran ' . $payment->number)
@section('page_title', 'Detail Pembayaran')

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.payments.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    @if ($canManage)
        <div class="rv-toolbar-actions">
            <form method="POST" action="{{ route('admin.payments.check', $payment) }}">
                @csrf
                <button type="submit" class="btn-secondary"><i class="fas fa-sync-alt"></i> Cek status ke Midtrans</button>
            </form>
        </div>
    @endif
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-receipt"></i> {{ $payment->number }}</div>
        <table class="rv-kv">
            <tr><th>Status</th><td><span class="status {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span></td></tr>
            <tr><th>Nominal</th><td><strong>@rupiah($payment->total())</strong> @if ($payment->fee) <span class="rv-muted">(biaya @rupiah($payment->fee))</span> @endif</td></tr>
            <tr><th>Keterangan</th><td>{{ $payment->description }}</td></tr>
            <tr><th>Lini / jenis</th><td>{{ $payment->line }} &middot; {{ $payment->purposeLabel() }}</td></tr>
            <tr><th>Pembayar</th><td>{{ $payment->user->name ?? '-' }} <span class="rv-muted">{{ $payment->user->email ?? '' }}</span></td></tr>
            <tr><th>Untuk</th><td>
                @if ($payment->payable_type) {{ class_basename($payment->payable_type) }} #{{ $payment->payable_id }} @else - @endif
            </td></tr>
            <tr><th>Metode</th><td>QRIS &middot; {{ ucfirst($payment->provider) }} ({{ $payment->meta['mode'] ?? '-' }})</td></tr>
            <tr><th>Order ID</th><td class="rv-mono rv-break">{{ $payment->provider_order_id }}</td></tr>
            <tr><th>Transaksi</th><td class="rv-mono rv-break">{{ $payment->provider_ref ?: '-' }}</td></tr>
            <tr><th>Dibuat</th><td>@wib($payment->created_at, 'd M Y H:i:s') WIB</td></tr>
            <tr><th>Batas bayar</th><td>@if ($payment->expires_at) @wib($payment->expires_at, 'd M Y H:i:s') WIB @else - @endif</td></tr>
            <tr><th>Lunas</th><td>@if ($payment->paid_at) @wib($payment->paid_at, 'd M Y H:i:s') WIB @else - @endif</td></tr>
            <tr><th>Cek terakhir</th><td>@if ($payment->last_checked_at) @wib($payment->last_checked_at, 'd M Y H:i:s') WIB @else - @endif</td></tr>
        </table>
    </div>

    <div>
        @if ($payment->isPending() && (int) $payment->user_id === (int) auth()->id())
            <div class="card">
                <div class="card-header"><i class="fas fa-qrcode"></i> QR pembayaran</div>
                @include('partials.payment-qr', [
                    'payment'   => $payment,
                    'statusUrl' => route('admin.payments.status', $payment),
                    'sandbox'   => ! config('services.midtrans.is_production'),
                ])
            </div>
        @endif

        <div class="card">
            <div class="card-header"><i class="fas fa-stream"></i> Riwayat ({{ $payment->events->count() }})</div>
            <div class="rv-list">
                @forelse ($payment->events as $event)
                    <details class="rv-row" style="display:block;">
                        <summary style="cursor:pointer;">
                            <strong>{{ $event->typeLabel() }}</strong>
                            <span class="rv-muted">&middot; {{ $event->provider_status ?: $event->status }} &middot; @wib($event->created_at, 'd M H:i:s')</span>
                            @if ($event->ip) <span class="rv-muted rv-mono">&middot; {{ $event->ip }}</span> @endif
                        </summary>
                        @if ($event->data)
                            <pre class="rv-json">{{ json_encode($event->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                        @endif
                    </details>
                @empty
                    <div class="rv-muted" style="padding:0.5rem 0;">Belum ada riwayat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection