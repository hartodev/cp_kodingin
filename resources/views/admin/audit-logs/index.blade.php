@extends('admin.layouts.app')

@section('title', 'Audit Log')
@section('page_title', 'Audit Log')

@php
    $groupLabels = [
        'admin' => 'Aksi panel admin', 'auth' => 'Login / logout', 'roles' => 'Peran & izin',
        'settings' => 'Pengaturan', 'auditlog' => 'Audit log', 'order' => 'Order', 'payment' => 'Pembayaran',
    ];
    $hasFilter = collect($filters)->filter()->isNotEmpty();
@endphp

@section('content')

<div class="rv-kpis">
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-database"></i></span>
        <span class="rv-kpi-label">Total catatan</span>
        <strong class="rv-kpi-value">{{ number_format($summary['total'], 0, ',', '.') }}</strong>
        <small>disimpan 365 hari</small>
    </div>
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-calendar-alt"></i></span>
        <span class="rv-kpi-label">30 hari terakhir</span>
        <strong class="rv-kpi-value">{{ number_format($summary['month'], 0, ',', '.') }}</strong>
        <small>aktivitas tercatat</small>
    </div>
    <a class="rv-kpi {{ $summary['failed'] ? 'is-warn' : '' }}" href="{{ route('admin.audit-logs.index', ['status' => 'gagal']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-exclamation-triangle"></i></span>
        <span class="rv-kpi-label">Aksi gagal (30 hari)</span>
        <strong class="rv-kpi-value">{{ $summary['failed'] }}</strong>
        <small>status 400 ke atas</small>
    </a>
    <a class="rv-kpi {{ $summary['logins_failed'] ? 'is-alert' : '' }}" href="{{ route('admin.audit-logs.index', ['grup' => 'auth', 'q' => 'auth.gagal']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-user-lock"></i></span>
        <span class="rv-kpi-label">Login admin gagal (30 hari)</span>
        <strong class="rv-kpi-value">{{ $summary['logins_failed'] }}</strong>
        <small>{{ $summary['logins_failed'] ? 'cek IP-nya' : 'aman' }}</small>
    </a>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari keterangan, aksi, rute, IP..." value="{{ $filters['q'] }}">
        <select name="user" class="form-control">
            <option value="">Semua akun</option>
            @foreach ($actors as $actor)
                <option value="{{ $actor->id }}" {{ $filters['user'] == $actor->id ? 'selected' : '' }}>{{ $actor->name }}</option>
            @endforeach
        </select>
        <select name="grup" class="form-control">
            <option value="">Semua jenis</option>
            @foreach ($actionGroups as $grp => $n)
                <option value="{{ $grp }}" {{ $filters['grup'] === $grp ? 'selected' : '' }}>{{ $groupLabels[$grp] ?? ucfirst($grp) }} ({{ $n }})</option>
            @endforeach
        </select>
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            <option value="ok" {{ $filters['status'] === 'ok' ? 'selected' : '' }}>Berhasil</option>
            <option value="gagal" {{ $filters['status'] === 'gagal' ? 'selected' : '' }}>Gagal</option>
        </select>
        <input type="date" name="dari" class="form-control rv-date" value="{{ $filters['dari'] }}" title="Dari tanggal (WIB)">
        <input type="date" name="sampai" class="form-control rv-date" value="{{ $filters['sampai'] }}" title="Sampai tanggal (WIB)">
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.audit-logs.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
        <a href="{{ route('admin.audit-logs.export', array_filter($filters)) }}" class="btn-secondary rv-push-right" title="Maksimal 10.000 baris, sesuai filter">
            <i class="fas fa-file-csv"></i> Ekspor CSV
        </a>
    </form>
</div>

<div class="data-section">
    <div class="section-header">
        <div class="section-title">
            <div class="section-icon"><i class="fas fa-history"></i></div>
            Aktivitas
            <span class="rv-muted">({{ number_format($logs->total(), 0, ',', '.') }})</span>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:150px;">Waktu (WIB)</th>
                    <th>Oleh</th>
                    <th>Aktivitas</th>
                    <th style="width:90px;">Status</th>
                    <th style="width:130px;">IP</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php $bad = ($log->status ?? 200) >= 400; @endphp
                    <tr>
                        <td class="rv-muted">
                            @wib($log->created_at, 'd M Y')<br>
                            <strong class="rv-mono">@wib($log->created_at, 'H:i:s')</strong>
                        </td>
                        <td>
                            <strong>{{ $log->user->name ?? 'Sistem / tamu' }}</strong>
                            @if ($log->user?->trashed()) <span class="rv-chip">dihapus</span> @endif
                            <div class="rv-muted">{{ $log->user->email ?? '' }}</div>
                        </td>
                        <td>
                            <div>{{ $log->description ?: $log->action }}</div>
                            <div class="rv-muted"><code>{{ $log->action }}</code>
                                @if ($log->method) &middot; {{ $log->method }} @endif
                            </div>
                        </td>
                        <td>
                            @if ($log->status)
                                <span class="status {{ $bad ? 'inactive' : 'verified' }}">{{ $log->status }}</span>
                            @else
                                <span class="rv-muted">-</span>
                            @endif
                        </td>
                        <td class="rv-mono rv-muted">{{ $log->ip ?: '-' }}</td>
                        <td>
                            <a href="{{ route('admin.audit-logs.show', $log) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state"><i class="fas fa-history"></i><p>{{ $hasFilter ? 'Tidak ada catatan yang cocok dengan filter.' : 'Belum ada aktivitas tercatat.' }}</p></div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div class="pagination">{{ $logs->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection