@extends('admin.layouts.app')

@section('title', 'Penawaran')
@section('page_title', 'Rinova Tech - Penawaran')

@php $hasFilter = collect($filters)->filter()->isNotEmpty(); @endphp

@section('content')

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.tech.quotations.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari nomor, judul, klien..." value="{{ $filters['q'] }}">
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            @foreach (['draft', 'sent', 'accepted', 'rejected'] as $k)
                <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ \App\Models\TechQuotation::STATUSES[$k] }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.tech.quotations.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
        <a href="{{ route('admin.tech.quotations.create') }}" class="btn-primary rv-push-right"><i class="fas fa-plus"></i> Penawaran baru</a>
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:140px;">Nomor</th>
                    <th>Judul / klien</th>
                    <th style="width:140px;">Total</th>
                    <th style="width:130px;">Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($quotations as $q)
                    <tr>
                        <td><strong class="rv-mono">{{ $q->number }}</strong><div class="rv-muted">@wib($q->created_at, 'd M Y')</div></td>
                        <td><strong>{{ $q->title }}</strong><div class="rv-muted">{{ $q->client_name }} &middot; {{ $q->client_email }}</div></td>
                        <td><strong>@rupiah($q->total)</strong></td>
                        <td><span class="status {{ $q->statusClass() }}">{{ $q->statusLabel() }}</span></td>
                        <td><a href="{{ route('admin.tech.quotations.show', $q) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-file-invoice"></i><p>Belum ada penawaran.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($quotations->hasPages())
        <div class="pagination">{{ $quotations->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection