@extends('user.layouts.app')
@section('title', 'Proyek Saya')
@section('page_title', 'Proyek Saya')

@section('content')
    <div class="dash-card" style="margin-bottom:1.5rem;">
        <div style="font-weight:700;margin-bottom:1rem;"><i class="fas fa-laptop-code" style="color:var(--gold);margin-right:0.4rem;"></i> Proyek</div>
        @forelse ($projects as $p)
            <a href="{{ route('user.tech.project', $p) }}" style="display:block;padding:0.9rem 0;border-bottom:1px solid rgba(127,127,127,0.18);color:inherit;text-decoration:none;">
                <div style="display:flex;justify-content:space-between;gap:1rem;">
                    <strong>{{ $p->title }}</strong>
                    <span style="font-size:0.8rem;color:var(--text-muted);">{{ $p->statusLabel() }}</span>
                </div>
                <div style="height:8px;background:rgba(127,127,127,0.2);border-radius:999px;margin-top:0.5rem;overflow:hidden;">
                    <div style="height:100%;width:{{ (int) $p->progress }}%;background:var(--gold);"></div>
                </div>
                <small style="color:var(--text-muted);font-family:monospace;">{{ $p->number }} &middot; {{ (int) $p->progress }}%</small>
            </a>
        @empty
            <div style="color:var(--text-muted);">Belum ada proyek. <a href="{{ url('/tech') }}">Ajukan konsultasi</a>.</div>
        @endforelse
    </div>

    @if ($quotations->isNotEmpty())
        <div class="dash-card">
            <div style="font-weight:700;margin-bottom:1rem;"><i class="fas fa-file-invoice" style="color:var(--gold);margin-right:0.4rem;"></i> Penawaran</div>
            @foreach ($quotations as $q)
                <a href="{{ $q->publicUrl() }}" style="display:flex;justify-content:space-between;gap:1rem;padding:0.7rem 0;border-bottom:1px solid rgba(127,127,127,0.18);color:inherit;text-decoration:none;">
                    <span><strong>{{ $q->title }}</strong><br><small style="color:var(--text-muted);font-family:monospace;">{{ $q->number }}</small></span>
                    <span style="text-align:right;">@rupiah($q->total)<br><small style="color:var(--text-muted);">{{ $q->statusLabel() }}</small></span>
                </a>
            @endforeach
        </div>
    @endif
@endsection