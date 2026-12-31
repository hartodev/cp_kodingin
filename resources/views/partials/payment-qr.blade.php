{{-- QR QRIS + hitung mundur + polling. Variabel: $payment, $statusUrl, $sandbox (bool) --}}
<div class="rv-pay" id="rv-pay"
     data-status-url="{{ $statusUrl }}"
     data-left="{{ $payment->secondsLeft() }}"
     data-state="{{ $payment->status }}">
    @if ($payment->isPending())
        <div class="rv-pay-amount">@rupiah($payment->total())</div>
        <div class="rv-pay-qr">
            @if ($payment->qr_url)
                <img src="{{ $payment->qr_url }}" alt="QRIS {{ $payment->number }}" width="260" height="260">
            @else
                <div class="rv-pay-noqr">Gambar QR tidak tersedia. Muat ulang halaman.</div>
            @endif
        </div>
        <div class="rv-pay-timer">Bayar sebelum <strong id="rv-pay-left">--:--</strong></div>
        <div class="rv-pay-hint">Scan dengan aplikasi e-wallet atau mobile banking yang mendukung QRIS. Status diperbarui otomatis.</div>
        @if ($sandbox && $payment->qr_url)
            <div class="rv-pay-sandbox">
                <strong>Mode Sandbox.</strong> Uang sungguhan tidak bisa dipakai. Buka
                <a href="https://simulator.sandbox.midtrans.com/v2/qris/index" target="_blank" rel="noopener">QRIS Simulator Midtrans</a>,
                tempel URL gambar QR di bawah, lalu klik bayar.
                <input type="text" readonly value="{{ $payment->qr_url }}" onclick="this.select()">
            </div>
        @endif
    @elseif ($payment->isPaid())
        <div class="rv-pay-done is-ok"><i class="fas fa-check-circle"></i> Pembayaran diterima
            @if ($payment->paid_at) <small>@wib($payment->paid_at, 'd M Y H:i') WIB</small> @endif
        </div>
    @else
        <div class="rv-pay-done is-bad"><i class="fas fa-times-circle"></i> {{ $payment->statusLabel() }}</div>
    @endif
</div>

<style>
    .rv-pay { text-align:center; }
    .rv-pay-amount { font-size:1.8rem; font-weight:800; margin-bottom:0.8rem; }
    .rv-pay-qr { display:inline-block; padding:12px; background:#fff; border-radius:14px; }
    .rv-pay-qr img { display:block; width:260px; height:260px; max-width:100%; }
    .rv-pay-noqr { width:260px; padding:3rem 1rem; color:#555; }
    .rv-pay-timer { margin-top:1rem; font-size:0.95rem; }
    .rv-pay-timer strong { font-family:monospace; font-size:1.15rem; }
    .rv-pay-hint { margin-top:0.4rem; font-size:0.82rem; opacity:0.75; }
    .rv-pay-sandbox { margin:1rem auto 0; max-width:460px; text-align:left; font-size:0.8rem; padding:0.8rem; border-radius:10px;
        border:1px dashed color-mix(in srgb, currentColor 35%, transparent); }
    .rv-pay-sandbox input { width:100%; margin-top:0.5rem; font-family:monospace; font-size:0.75rem; padding:0.4rem; }
    .rv-pay-done { font-size:1.2rem; font-weight:700; padding:1.5rem 0; }
    .rv-pay-done small { display:block; font-weight:400; font-size:0.85rem; opacity:0.75; margin-top:0.3rem; }
    .rv-pay-done.is-ok i { color:#22C55E; }
    .rv-pay-done.is-bad i { color:#EF4444; }
</style>

@if ($payment->isPending())
<script>
(function () {
    var box = document.getElementById('rv-pay');
    if (!box) return;
    var left = parseInt(box.getAttribute('data-left'), 10) || 0;
    var url = box.getAttribute('data-status-url');
    var out = document.getElementById('rv-pay-left');
    var done = false;

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function draw() {
        if (!out) return;
        var h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
        out.textContent = (h > 0 ? h + ':' + pad(m) : m) + ':' + pad(s);
    }
    function poll() {
        if (done) return;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (j) {
                if (!j || !j.data) return;
                if (j.data.status !== 'pending') { done = true; window.location.reload(); return; }
                left = j.data.expires_in;
            })
            .catch(function () {});
    }
    draw();
    setInterval(function () { if (left > 0) { left--; draw(); } }, 1000);
    setInterval(poll, 5000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();
</script>
@endif