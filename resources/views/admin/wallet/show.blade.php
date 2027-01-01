@extends('admin.layouts.app')

@section('title', 'Saldo ' . $member->name)
@section('page_title', 'Saldo ' . $member->name)

@section('content')

<div class="rv-kpis">
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-wallet"></i></span><span class="rv-kpi-label">Saldo</span>
        <strong class="rv-kpi-value" style="{{ $wallet->balance < 0 ? 'color:#EF4444' : '' }}">@rupiah($wallet->balance)</strong><small>{{ $member->email }}</small></div>
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-lock"></i></span><span class="rv-kpi-label">Ditahan</span>
        <strong class="rv-kpi-value">@rupiah($wallet->held)</strong><small>tersedia @rupiah($wallet->available())</small></div>
    <div class="rv-kpi {{ $wallet->isFrozen() ? 'is-warn' : '' }}"><span class="rv-kpi-icon"><i class="fas fa-shield-alt"></i></span><span class="rv-kpi-label">Status</span>
        <strong class="rv-kpi-value">{{ $wallet->isFrozen() ? 'Dibekukan' : 'Aktif' }}</strong><small>{{ $wallet->frozen_reason }}</small></div>
</div>

@can('keuangan.kelola')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1.5rem;margin-bottom:1.5rem;">
    <div class="card">
        <div class="card-header"><i class="fas fa-balance-scale"></i> Penyesuaian saldo</div>
        <form method="POST" action="{{ route('admin.wallet.adjust', $member) }}" class="rv-filter" onsubmit="return confirm('Simpan penyesuaian saldo? Tercatat di audit log.');">
            @csrf
            <select name="direction" class="form-control" style="max-width:130px;"><option value="credit">Tambah</option><option value="debit">Kurangi</option></select>
            <input type="number" name="amount" class="form-control" min="1" placeholder="Nominal" style="max-width:140px;" required>
            <input type="text" name="note" class="form-control" maxlength="200" placeholder="Alasan (wajib)" required>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><i class="fas fa-ban"></i> Bekukan saldo</div>
        <form method="POST" action="{{ route('admin.wallet.freeze', $member) }}" class="rv-filter">
            @csrf
            @if ($wallet->isFrozen())
                <input type="hidden" name="frozen" value="0">
                <button type="submit" class="btn-primary"><i class="fas fa-unlock"></i> Aktifkan kembali</button>
            @else
                <input type="hidden" name="frozen" value="1">
                <input type="text" name="reason" class="form-control" maxlength="200" placeholder="Alasan" required>
                <button type="submit" class="btn-secondary" onclick="return confirm('Bekukan? Member tidak bisa belanja atau menarik saldo.');"><i class="fas fa-lock"></i> Bekukan</button>
            @endif
        </form>
    </div>
</div>
@endcan

<div class="data-section" style="margin-bottom:1.5rem;">
    <div class="section-header"><div class="section-title">Riwayat saldo</div></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th style="width:150px;">Waktu</th><th>Keterangan</th><th style="width:130px;">Mutasi</th><th style="width:130px;">Saldo</th><th style="width:120px;">Oleh</th></tr></thead>
            <tbody>
                @forelse ($mutations as $m)
                    <tr>
                        <td>@wib($m->created_at, 'd M Y H:i')</td>
                        <td>{{ $m->description }}<div class="rv-muted">{{ $m->kindLabel() }}</div></td>
                        <td>
                            @if ($m->sign() === 0)
                                <span class="rv-muted">{{ $m->type === 'hold' ? 'tahan' : 'lepas' }} @rupiah($m->amount)</span>
                            @else
                                <strong style="color:{{ $m->sign() > 0 ? '#16A34A' : '#DC2626' }}">{{ $m->sign() > 0 ? '+' : '-' }}@rupiah($m->amount)</strong>
                            @endif
                        </td>
                        <td>@rupiah($m->balance_after)@if ($m->held_after)<div class="rv-muted">tahan @rupiah($m->held_after)</div>@endif</td>
                        <td class="rv-muted">{{ $m->creator->name ?? 'sistem' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><p>Belum ada riwayat.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($mutations->hasPages()) <div class="pagination">{{ $mutations->links('pagination::simple-default') }}</div> @endif
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1.5rem;">
    <div class="data-section">
        <div class="section-header"><div class="section-title">Isi saldo terakhir</div></div>
        @forelse ($topups as $t)
            <div class="rv-muted" style="padding:.3rem 0;"><span class="rv-mono">{{ $t->number }}</span> &middot; @rupiah($t->amount) &middot; {{ $t->statusLabel() }}</div>
        @empty
            <p class="rv-muted">-</p>
        @endforelse
    </div>
    <div class="data-section">
        <div class="section-header"><div class="section-title">Penarikan terakhir</div></div>
        @forelse ($withdrawals as $w)
            <div class="rv-muted" style="padding:.3rem 0;"><span class="rv-mono">{{ $w->number }}</span> &middot; @rupiah($w->amount) &middot; {{ $w->statusLabel() }}</div>
        @empty
            <p class="rv-muted">-</p>
        @endforelse
    </div>
</div>
@endsection