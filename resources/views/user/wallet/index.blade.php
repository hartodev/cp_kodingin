@extends('user.layouts.app')
@section('title', 'Saldo')
@section('page_title', 'Saldo Saya')

@section('content')
    @if ($wallet->isFrozen())
        <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-ban"></i> <span>Saldo dibekukan{{ $wallet->frozen_reason ? ': ' . $wallet->frozen_reason : '' }}. Hubungi admin.</span></div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1.5rem;">
        <div class="dash-card"><small style="color:var(--text-muted);"><i class="fas fa-wallet"></i> Saldo tersedia</small>
            <div style="font-weight:900;font-size:1.5rem;">@rupiah($wallet->available())</div></div>
        @if ($wallet->held > 0)
            <div class="dash-card"><small style="color:var(--text-muted);"><i class="fas fa-lock"></i> Ditahan (penarikan)</small>
                <div style="font-weight:900;font-size:1.3rem;">@rupiah($wallet->held)</div></div>
        @endif
        @if ($wallet->balance < 0)
            <div class="dash-card"><small style="color:#EF4444;"><i class="fas fa-exclamation-triangle"></i> Saldo minus</small>
                <div style="font-weight:900;font-size:1.3rem;color:#EF4444;">@rupiah($wallet->balance)</div></div>
        @endif
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.5rem;margin-bottom:1.5rem;">
        <div class="dash-card">
            <strong style="display:block;margin-bottom:0.4rem;"><i class="fas fa-plus-circle"></i> Isi saldo</strong>
            <small style="display:block;color:var(--text-muted);margin-bottom:0.8rem;">Bayar dengan QRIS (semua e-wallet dan m-banking). Antara @rupiah($limits['topup_min']) dan @rupiah($limits['topup_max']).</small>
            <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.6rem;">
                @foreach ([20000, 50000, 100000, 200000, 500000] as $preset)
                    @if ($preset >= $limits['topup_min'] && $preset <= $limits['topup_max'])
                        <button type="button" class="btn-secondary" onclick="document.getElementById('topupAmount').value={{ $preset }}">@rupiah($preset)</button>
                    @endif
                @endforeach
            </div>
            <form method="POST" action="{{ route('user.wallet.topup') }}" style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                @csrf
                <input type="number" id="topupAmount" name="amount" class="form-control" min="{{ $limits['topup_min'] }}" max="{{ $limits['topup_max'] }}" step="1000"
                    value="{{ old('amount', 50000) }}" style="max-width:200px;" required>
                <button type="submit" class="btn-primary" {{ $wallet->isFrozen() ? 'disabled' : '' }}><i class="fas fa-qrcode"></i> Bayar QRIS</button>
            </form>
            @if ($topups->count())
                <div style="margin-top:1rem;font-size:0.85rem;">
                    @foreach ($topups as $t)
                        <div style="display:flex;justify-content:space-between;padding:0.35rem 0;border-bottom:1px solid rgba(127,127,127,0.15);">
                            <span><span style="font-family:monospace;">{{ $t->number }}</span> &middot; {{ $t->statusLabel() }}</span><strong>@rupiah($t->amount)</strong>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="dash-card">
            <strong style="display:block;margin-bottom:0.4rem;"><i class="fas fa-hand-holding-usd"></i> Tarik saldo</strong>
            @if ($limits['withdraw_enabled'])
                <small style="display:block;color:var(--text-muted);margin-bottom:0.8rem;">Ditransfer manual oleh admin ke rekening Anda, 1-2 hari kerja. Minimal @rupiah($limits['withdraw_min']).</small>
                <form method="POST" action="{{ route('user.wallet.withdraw') }}" style="display:grid;gap:0.5rem;">
                    @csrf
                    <input type="number" name="amount" class="form-control" min="{{ $limits['withdraw_min'] }}" step="1000" placeholder="Nominal" value="{{ old('amount') }}" required>
                    <input type="text" name="bank_name" class="form-control" maxlength="60" placeholder="Bank / e-wallet (BCA, DANA, ...)" value="{{ old('bank_name') }}" required>
                    <input type="text" name="bank_account_no" class="form-control" maxlength="40" placeholder="Nomor rekening" value="{{ old('bank_account_no') }}" required>
                    <input type="text" name="bank_account_name" class="form-control" maxlength="120" placeholder="Atas nama" value="{{ old('bank_account_name', auth()->user()->name) }}" required>
                    <button type="submit" class="btn-primary" {{ $wallet->available() < $limits['withdraw_min'] || $wallet->isFrozen() ? 'disabled' : '' }}><i class="fas fa-paper-plane"></i> Ajukan penarikan</button>
                </form>
            @else
                <small style="color:var(--text-muted);">Penarikan saldo sedang ditutup.</small>
            @endif
            @foreach ($withdrawals as $wd)
                <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;padding:0.5rem 0;border-bottom:1px solid rgba(127,127,127,0.15);font-size:0.85rem;">
                    <span><span style="font-family:monospace;">{{ $wd->number }}</span> &middot; @rupiah($wd->amount)<br>
                        <small style="color:var(--text-muted);">{{ $wd->statusLabel() }} &middot; @wib($wd->created_at, 'd M Y H:i')
                            @if ($wd->transfer_ref) &middot; ref {{ $wd->transfer_ref }} @endif @if ($wd->admin_note) &middot; {{ $wd->admin_note }} @endif</small></span>
                    @if ($wd->status === 'requested')
                        <form method="POST" action="{{ route('user.wallet.withdrawals.cancel', $wd) }}" onsubmit="return confirm('Batalkan penarikan ini?');">@csrf
                            <button type="submit" class="btn-secondary">Batal</button></form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="dash-card">
        <strong style="display:block;margin-bottom:0.8rem;">Riwayat saldo</strong>
        @forelse ($mutations as $m)
            <div style="display:flex;justify-content:space-between;gap:1rem;padding:0.5rem 0;border-bottom:1px solid rgba(127,127,127,0.15);font-size:0.88rem;">
                <span>{{ $m->description }}<br><small style="color:var(--text-muted);">{{ $m->kindLabel() }} &middot; @wib($m->created_at, 'd M Y H:i')</small></span>
                <span style="text-align:right;white-space:nowrap;">
                    @if ($m->sign() === 0)
                        <strong style="color:var(--text-muted);">{{ $m->type === 'hold' ? 'ditahan' : 'dilepas' }} @rupiah($m->amount)</strong>
                    @else
                        <strong style="color:{{ $m->sign() > 0 ? '#22C55E' : '#EF4444' }};">{{ $m->sign() > 0 ? '+' : '-' }}@rupiah($m->amount)</strong>
                    @endif
                    <br><small style="color:var(--text-muted);">saldo @rupiah($m->balance_after)</small>
                </span>
            </div>
        @empty
            <div style="color:var(--text-muted);">Belum ada riwayat.</div>
        @endforelse
        @if ($mutations->hasPages()) <div style="margin-top:1rem;">{{ $mutations->links('pagination::simple-default') }}</div> @endif
    </div>
@endsection