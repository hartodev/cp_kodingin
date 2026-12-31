@extends('admin.layouts.app')

@section('title', 'Penarikan Seller')
@section('page_title', 'Penarikan Saldo Seller')

@section('content')

<div class="rv-kpis">
    <a class="rv-kpi {{ $summary['open_count'] ? 'is-warn' : '' }}" href="{{ route('admin.market.withdrawals.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-hand-holding-usd"></i></span><span class="rv-kpi-label">Menunggu proses</span>
        <strong class="rv-kpi-value">@rupiah($summary['open_amount'])</strong><small>{{ $summary['open_count'] }} pengajuan</small></a>
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-check-circle"></i></span><span class="rv-kpi-label">Ditransfer 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['paid_month'])</strong><small>ke seller</small></div>
</div>

@can('keuangan.kelola')
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-header"><i class="fas fa-cog"></i> Pengaturan</div>
        <form method="POST" action="{{ route('admin.market.withdrawals.settings') }}" class="rv-filter">
            @csrf @method('PUT')
            <label class="rv-muted">Minimal penarikan (Rp)</label>
            <input type="number" name="minimum" class="form-control" min="10000" step="1000" value="{{ $minimum }}" style="max-width:160px;">
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
@endcan

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.market.withdrawals.index') }}" class="rv-filter">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Perlu diproses</option>
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
            @foreach (\App\Models\MarketWithdrawal::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th style="width:150px;">Nomor</th><th>Toko / rekening</th><th style="width:130px;">Nominal</th><th style="width:170px;">Status</th><th style="width:330px;">Proses</th></tr></thead>
            <tbody>
                @forelse ($items as $wd)
                    <tr>
                        <td><strong class="rv-mono">{{ $wd->number }}</strong><div class="rv-muted">@wib($wd->created_at, 'd M Y H:i')</div></td>
                        <td>
                            <strong>{{ $wd->seller->store_name ?? '-' }}</strong> <span class="rv-muted">{{ $wd->seller->user->email ?? '' }}</span>
                            <div class="rv-mono">{{ $wd->bank_name }} {{ $wd->bank_account_no }} a.n. {{ $wd->bank_account_name }}</div>
                        </td>
                        <td><strong>@rupiah($wd->amount)</strong></td>
                        <td>
                            <span class="status {{ $wd->statusClass() }}">{{ $wd->statusLabel() }}</span>
                            @if ($wd->transfer_ref) <div class="rv-muted">Ref {{ $wd->transfer_ref }}</div> @endif
                            @if ($wd->admin_note) <div class="rv-muted">{{ $wd->admin_note }}</div> @endif
                        </td>
                        <td>
                            @if ($wd->isOpen())
                                @can('keuangan.kelola')
                                    <form method="POST" action="{{ route('admin.market.withdrawals.process', $wd) }}" class="rv-filter" style="gap:0.4rem;">
                                        @csrf
                                        <input type="text" name="transfer_ref" class="form-control" maxlength="120" placeholder="Ref transfer" style="max-width:120px;">
                                        <input type="text" name="admin_note" class="form-control" maxlength="255" placeholder="Alasan tolak" style="max-width:110px;">
                                        @if ($wd->status === 'requested')
                                            <button type="submit" name="action" value="approve" class="btn-secondary" title="Setujui"><i class="fas fa-check"></i></button>
                                        @endif
                                        <button type="submit" name="action" value="paid" class="btn-primary" title="Sudah ditransfer"><i class="fas fa-money-check-alt"></i></button>
                                        <button type="submit" name="action" value="reject" class="btn-secondary" title="Tolak" onclick="return confirm('Tolak penarikan ini? Saldo dikembalikan ke seller.');"><i class="fas fa-times"></i></button>
                                    </form>
                                @else
                                    <span class="rv-muted">Butuh izin keuangan.kelola</span>
                                @endcan
                            @else
                                <span class="rv-muted">{{ $wd->processor->name ?? '-' }} @if ($wd->paid_at) &middot; @wib($wd->paid_at, 'd M H:i') @endif</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-hand-holding-usd"></i><p>Tidak ada pengajuan penarikan.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages()) <div class="pagination">{{ $items->links('pagination::simple-default') }}</div> @endif
</div>

@endsection