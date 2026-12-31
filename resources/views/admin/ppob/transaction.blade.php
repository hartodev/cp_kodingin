@extends('admin.layouts.app')

@section('title', 'Transaksi ' . $tx->number)
@section('page_title', 'Detail Transaksi PPOB')

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.ppob.transactions.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    @if (in_array($tx->status, ['paid', 'processing'], true))
        <div class="rv-toolbar-actions">
            <form method="POST" action="{{ route('admin.ppob.transactions.check', $tx) }}">
                @csrf
                <button type="submit" class="btn-secondary"><i class="fas fa-sync-alt"></i> {{ $tx->status === 'paid' ? 'Kirim ke Digiflazz' : 'Cek status Digiflazz' }}</button>
            </form>
        </div>
    @endif
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-mobile-alt"></i> {{ $tx->number }}</div>
        <table class="rv-kv">
            <tr><th>Status</th><td><span class="status {{ $tx->statusClass() }}">{{ $tx->statusLabel() }}</span></td></tr>
            <tr><th>Produk</th><td>{{ $tx->product_name }} <span class="rv-muted">(<code>{{ $tx->buyer_sku_code }}</code>)</span></td></tr>
            <tr><th>Nomor tujuan</th><td class="rv-mono">{{ $tx->customer_no }}</td></tr>
            <tr><th>Pembeli</th><td>{{ $tx->user->name ?? '-' }} <span class="rv-muted">{{ $tx->user->email ?? '' }}</span></td></tr>
            <tr><th>Harga jual</th><td><strong>@rupiah($tx->sell_price)</strong></td></tr>
            <tr><th>Modal</th><td>@rupiah($tx->provider_price ?? $tx->base_price) <span class="rv-muted">(saat pesan @rupiah($tx->base_price))</span></td></tr>
            <tr><th>Ref ID</th><td class="rv-mono">{{ $tx->ref_id }}</td></tr>
            <tr><th>Digiflazz</th><td>{{ $tx->provider_status ?: '-' }} @if ($tx->rc) <span class="rv-muted">rc {{ $tx->rc }}</span> @endif</td></tr>
            <tr><th>Pesan</th><td>{{ $tx->message ?: '-' }}</td></tr>
            <tr><th>SN / token</th><td class="rv-mono rv-break">{{ $tx->sn ?: '-' }}</td></tr>
            <tr><th>Percobaan</th><td>{{ $tx->attempts }} kali</td></tr>
            <tr><th>Dibuat</th><td>@wib($tx->created_at, 'd M Y H:i:s') WIB</td></tr>
            <tr><th>Dikirim</th><td>@if ($tx->sent_at) @wib($tx->sent_at, 'd M Y H:i:s') WIB @else - @endif</td></tr>
            <tr><th>Selesai</th><td>@if ($tx->completed_at) @wib($tx->completed_at, 'd M Y H:i:s') WIB @else - @endif</td></tr>
        </table>
    </div>

    <div>
        @if ($tx->refund_status)
            <div class="card">
                <div class="card-header"><i class="fas fa-undo"></i> Refund</div>
                @if ($tx->refund_status === 'needed')
                    <p class="rv-muted">Transaksi gagal setelah dibayar. Kembalikan dana @rupiah($tx->sell_price) ke pengguna, lalu catat di sini.</p>
                    <form method="POST" action="{{ route('admin.ppob.transactions.refund', $tx) }}">
                        @csrf
                        <textarea name="refund_note" class="form-control" rows="2" maxlength="250" required placeholder="Contoh: transfer DANA 0812xxx, 1 Jan 2027">{{ old('refund_note') }}</textarea>
                        <button type="submit" class="btn-primary" style="margin-top:0.6rem;"><i class="fas fa-check"></i> Tandai sudah dikembalikan</button>
                    </form>
                @else
                    <table class="rv-kv">
                        <tr><th>Status</th><td><span class="status verified">Sudah dikembalikan</span></td></tr>
                        <tr><th>Catatan</th><td>{{ $tx->refund_note ?: '-' }}</td></tr>
                        <tr><th>Oleh</th><td>{{ $tx->refundedBy->name ?? 'Sistem' }}</td></tr>
                        <tr><th>Waktu</th><td>@if ($tx->refunded_at) @wib($tx->refunded_at, 'd M Y H:i') WIB @else - @endif</td></tr>
                    </table>
                @endif
            </div>
        @endif

        <div class="card">
            <div class="card-header"><i class="fas fa-qrcode"></i> Pembayaran</div>
            @forelse ($payments as $payment)
                <div class="rv-filter" style="margin-bottom:0.5rem;">
                    <span class="rv-mono">{{ $payment->number }}</span>
                    <span class="status {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span>
                    @can('keuangan.lihat')
                        <a href="{{ route('admin.payments.show', $payment) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a>
                    @endcan
                </div>
            @empty
                <div class="rv-muted">Belum ada pembayaran.</div>
            @endforelse
        </div>

        @if ($tx->meta)
            <div class="card">
                <div class="card-header"><i class="fas fa-code"></i> Jawaban Digiflazz terakhir</div>
                <pre class="rv-json">{{ json_encode($tx->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            </div>
        @endif
    </div>
</div>

@endsection