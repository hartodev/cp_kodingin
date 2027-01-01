@extends('admin.layouts.app')

@section('title', 'Saldo Member')
@section('page_title', 'Saldo Member')

@section('content')

<div class="rv-kpis">
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-wallet"></i></span><span class="rv-kpi-label">Total saldo member</span>
        <strong class="rv-kpi-value">@rupiah($summary['total'])</strong><small>{{ $summary['wallets'] }} akun bersaldo. Ini kewajiban ke member.</small></div>
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-lock"></i></span><span class="rv-kpi-label">Ditahan (penarikan)</span>
        <strong class="rv-kpi-value">@rupiah($summary['held'])</strong><small>menunggu transfer</small></div>
    <div class="rv-kpi"><span class="rv-kpi-icon"><i class="fas fa-qrcode"></i></span><span class="rv-kpi-label">Isi saldo 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['topup_30'])</strong><small>lewat QRIS</small></div>
    <a class="rv-kpi {{ $summary['negative'] ? 'is-warn' : '' }}" href="{{ route('admin.wallet.index', ['filter' => 'negative']) }}"><span class="rv-kpi-icon"><i class="fas fa-exclamation-triangle"></i></span><span class="rv-kpi-label">Saldo minus</span>
        <strong class="rv-kpi-value">{{ $summary['negative'] }}</strong><small>akibat refund QRIS</small></a>
</div>

@can('keuangan.kelola')
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-header"><i class="fas fa-cog"></i> Pengaturan saldo</div>
        <form method="POST" action="{{ route('admin.wallet.settings') }}" class="rv-filter">
            @csrf @method('PUT')
            <label class="rv-muted">Isi min</label><input type="number" name="topup_min" class="form-control" min="10000" step="1000" value="{{ $settings['topup_min'] }}" style="max-width:130px;">
            <label class="rv-muted">Isi maks</label><input type="number" name="topup_max" class="form-control" min="10000" step="1000" value="{{ $settings['topup_max'] }}" style="max-width:140px;">
            <label class="rv-muted">Tarik min</label><input type="number" name="withdraw_min" class="form-control" min="10000" step="1000" value="{{ $settings['withdraw_min'] }}" style="max-width:130px;">
            <label class="rv-muted"><input type="checkbox" name="withdraw_enabled" value="1" {{ $settings['withdraw_enabled'] ? 'checked' : '' }}> Penarikan dibuka</label>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
@endcan

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.wallet.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" value="{{ $q }}" placeholder="Cari nama / email" style="max-width:260px;">
        <select name="filter" class="form-control">
            <option value="">Semua</option>
            <option value="frozen" @selected(request('filter') === 'frozen')>Dibekukan</option>
            <option value="negative" @selected(request('filter') === 'negative')>Saldo minus</option>
        </select>
        <button type="submit" class="btn-secondary"><i class="fas fa-search"></i> Cari</button>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th>Member</th><th style="width:150px;">Saldo</th><th style="width:130px;">Ditahan</th><th style="width:120px;">Status</th><th style="width:90px;"></th></tr></thead>
            <tbody>
                @forelse ($items as $w)
                    <tr>
                        <td><strong>{{ $w->user->name ?? '-' }}</strong> <span class="rv-muted">{{ $w->user->email ?? '' }}</span></td>
                        <td><strong style="{{ $w->balance < 0 ? 'color:#EF4444' : '' }}">@rupiah($w->balance)</strong></td>
                        <td>@rupiah($w->held)</td>
                        <td><span class="status {{ $w->isFrozen() ? 'inactive' : 'verified' }}">{{ $w->isFrozen() ? 'Dibekukan' : 'Aktif' }}</span></td>
                        <td><a href="{{ route('admin.wallet.show', $w->user_id) }}" class="btn-secondary"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-wallet"></i><p>Belum ada saldo member.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages()) <div class="pagination">{{ $items->links('pagination::simple-default') }}</div> @endif
</div>
@endsection