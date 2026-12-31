@extends('admin.layouts.app')

@section('title', 'Proyek')
@section('page_title', 'Rinova Tech - Proyek')

@php $hasFilter = collect($filters)->filter()->isNotEmpty(); @endphp

@section('content')

<div class="rv-kpis">
    @foreach (['waiting_dp' => 'fas fa-hourglass-half', 'in_progress' => 'fas fa-code', 'review' => 'fas fa-vial'] as $st => $icon)
        <a class="rv-kpi" href="{{ route('admin.tech.projects.index', ['status' => $st]) }}">
            <span class="rv-kpi-icon"><i class="{{ $icon }}"></i></span>
            <span class="rv-kpi-label">{{ \App\Models\TechProject::STATUSES[$st] }}</span>
            <strong class="rv-kpi-value">{{ (int) ($counts[$st] ?? 0) }}</strong>
            <small>proyek</small>
        </a>
    @endforeach
    <div class="rv-kpi {{ $unpaid ? 'is-warn' : '' }}">
        <span class="rv-kpi-icon"><i class="fas fa-file-invoice-dollar"></i></span>
        <span class="rv-kpi-label">Invoice belum dibayar</span>
        <strong class="rv-kpi-value">@rupiah($unpaid)</strong>
        <small>semua proyek</small>
    </div>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.tech.projects.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari nomor, judul, klien..." value="{{ $filters['q'] }}">
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            @foreach (\App\Models\TechProject::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.tech.projects.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead><tr><th style="width:140px;">Nomor</th><th>Proyek / klien</th><th style="width:160px;">Progres</th><th style="width:140px;">Nilai</th><th style="width:130px;">Status</th><th style="width:50px;"></th></tr></thead>
            <tbody>
                @forelse ($projects as $p)
                    <tr>
                        <td><strong class="rv-mono">{{ $p->number }}</strong><div class="rv-muted">@wib($p->created_at, 'd M Y')</div></td>
                        <td><strong>{{ $p->title }}</strong><div class="rv-muted">{{ $p->user->name ?? '-' }} &middot; PJ {{ $p->manager->name ?? '-' }}</div></td>
                        <td>
                            <div style="height:8px;background:rgba(127,127,127,0.25);border-radius:999px;overflow:hidden;"><div style="height:100%;width:{{ (int) $p->progress }}%;background:var(--gold-pure, #F4C430);"></div></div>
                            <small class="rv-muted">{{ (int) $p->progress }}%</small>
                        </td>
                        <td><strong>@rupiah($p->contract_value)</strong></td>
                        <td><span class="status {{ $p->statusClass() }}">{{ $p->statusLabel() }}</span></td>
                        <td><a href="{{ route('admin.tech.projects.show', $p) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-tasks"></i><p>Belum ada proyek. Proyek dibuat otomatis saat klien menyetujui penawaran.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($projects->hasPages())
        <div class="pagination">{{ $projects->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection