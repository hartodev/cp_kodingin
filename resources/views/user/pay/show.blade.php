@extends('user.layouts.app')
@section('title', 'Transaksi ' . $tx->number)
@section('page_title', 'Detail Transaksi')

@section('content')
    <div style="max-width:560px;">
        <div class="dash-card" id="rv-ppob" data-waiting="{{ $tx->isWaiting() && $tx->status !== 'pending_payment' ? 1 : 0 }}"
             data-status-url="{{ route('user.pay.status', $tx) }}" data-state="{{ $tx->status }}">
            <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;margin-bottom:1.2rem;">
                <div>
                    <div style="font-weight:700;">{{ $tx->product_name }}</div>
                    <div style="font-size:0.8rem;color:var(--text-muted);font-family:monospace;">{{ $tx->number }}</div>
                </div>
                @include('user.pay._badge', ['tx' => $tx])
            </div>

            <div style="display:flex;flex-direction:column;gap:0.5rem;font-size:0.88rem;margin-bottom:1.2rem;">
                <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Nomor tujuan</span><strong style="font-family:monospace;">{{ $tx->customer_no }}</strong></div>
                <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Harga</span><strong>@rupiah($tx->sell_price)</strong></div>
                <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Waktu</span><span>@wib($tx->created_at, 'd M Y H:i') WIB</span></div>
            </div>

            @if ($tx->status === 'success' && $tx->sn)
                <div style="padding:1rem;border-radius:10px;border:1px dashed #22C55E;margin-bottom:1rem;">
                    <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">{{ $tx->category === 'PLN' ? 'Token listrik' : 'Serial number' }}</div>
                    <div style="font-family:monospace;font-size:1.1rem;font-weight:800;word-break:break-all;">{{ $tx->sn }}</div>
                </div>
            @elseif (in_array($tx->status, ['paid', 'processing'], true))
                <div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> <span>Transaksi sedang diproses. Halaman ini diperbarui otomatis.</span></div>
            @elseif ($tx->status === 'failed')
                <div class="alert alert-danger"><i class="fas fa-times-circle"></i>
                    <span>{{ $tx->refund_status === 'done' ? 'Dana sudah dikembalikan. ' . $tx->refund_note : 'Transaksi gagal. Dana ' . \App\Support\Money::format($tx->sell_price) . ' akan dikembalikan oleh admin.' }}</span></div>
            @elseif ($tx->status === 'cancelled')
                <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <span>Transaksi dibatalkan karena pembayaran tidak selesai.</span></div>
            @endif

            <div style="display:flex;gap:0.8rem;flex-wrap:wrap;">
                @if ($tx->status === 'pending_payment' && $payment && $payment->isPending())
                    <a href="{{ route('user.payments.show', $payment) }}" class="btn-primary"><i class="fas fa-qrcode"></i> Lanjutkan bayar</a>
                @endif
                <a href="{{ route('user.pay.index', ['category' => $tx->category, 'brand' => $tx->brand]) }}" class="btn-secondary"><i class="fas fa-redo"></i> Beli lagi</a>
                <a href="{{ route('user.pay.transactions') }}" class="btn-secondary"><i class="fas fa-list"></i> Riwayat</a>
            </div>
        </div>
    </div>

    @if ($tx->isWaiting() && $tx->status !== 'pending_payment')
    <script>
    (function () {
        var box = document.getElementById('rv-ppob');
        if (!box) return;
        var url = box.getAttribute('data-status-url'), state = box.getAttribute('data-state');
        setInterval(function () {
            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) { if (j && j.data && j.data.status !== state) window.location.reload(); })
                .catch(function () {});
        }, 5000);
    })();
    </script>
    @endif
@endsection