@extends('admin.layouts.app')

@section('title', 'Konsultasi')
@section('page_title', 'Rinova Tech - Konsultasi')

@php $hasFilter = collect($filters)->filter()->isNotEmpty(); @endphp

@section('content')

@unless (\App\Support\Rinova::lineEnabled('tech'))
    <div class="alert alert-info" style="margin-bottom:1.2rem;"><i class="fas fa-info-circle"></i>
        <span>Lini Rinova Tech masih nonaktif, jadi form konsultasi di /tech belum tampil. Aktifkan di Pengaturan &rarr; Lini.</span></div>
@endunless

<div class="rv-kpis">
    @foreach (['new' => 'fas fa-inbox', 'contacted' => 'fas fa-phone', 'quoted' => 'fas fa-file-invoice', 'won' => 'fas fa-handshake'] as $st => $icon)
        <a class="rv-kpi {{ $st === 'new' && ($counts[$st] ?? 0) ? 'is-warn' : '' }}" href="{{ route('admin.tech.leads.index', ['status' => $st]) }}">
            <span class="rv-kpi-icon"><i class="{{ $icon }}"></i></span>
            <span class="rv-kpi-label">{{ \App\Models\TechLead::STATUSES[$st] }}</span>
            <strong class="rv-kpi-value">{{ (int) ($counts[$st] ?? 0) }}</strong>
            <small>lead</small>
        </a>
    @endforeach
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.tech.leads.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari nomor, nama, email, perusahaan, WA..." value="{{ $filters['q'] }}">
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            @foreach (\App\Models\TechLead::STATUSES as $k => $v)
                <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <select name="service" class="form-control">
            <option value="">Semua layanan</option>
            @foreach (\App\Models\TechLead::SERVICES as $k => $v)
                <option value="{{ $k }}" {{ $filters['service'] === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.tech.leads.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
        <a href="{{ route('admin.tech.quotations.create') }}" class="btn-secondary rv-push-right"><i class="fas fa-plus"></i> Penawaran tanpa lead</a>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:140px;">Masuk (WIB)</th>
                    <th>Calon klien</th>
                    <th>Kebutuhan</th>
                    <th style="width:130px;">Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr>
                        <td class="rv-muted">@wib($lead->created_at, 'd M Y')<br><strong class="rv-mono">{{ $lead->number }}</strong></td>
                        <td>
                            <strong>{{ $lead->name }}</strong> @if ($lead->company) <span class="rv-muted">&middot; {{ $lead->company }}</span> @endif
                            <div class="rv-muted">{{ $lead->email }} &middot; {{ $lead->whatsapp }}</div>
                        </td>
                        <td>
                            <div>{{ $lead->serviceLabel() }} <span class="rv-muted">&middot; {{ $lead->budgetLabel() }}</span></div>
                            <div class="rv-muted">{{ \Illuminate\Support\Str::limit($lead->description, 90) }}</div>
                        </td>
                        <td>
                            <span class="status {{ $lead->statusClass() }}">{{ $lead->statusLabel() }}</span>
                            @if ($lead->quotations_count) <div class="rv-muted">{{ $lead->quotations_count }} penawaran</div> @endif
                        </td>
                        <td><a href="{{ route('admin.tech.leads.show', $lead) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-inbox"></i><p>{{ $hasFilter ? 'Tidak ada lead yang cocok.' : 'Belum ada permintaan konsultasi.' }}</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($leads->hasPages())
        <div class="pagination">{{ $leads->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection