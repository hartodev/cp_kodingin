@extends('user.layouts.app')
@section('title', $project->title)
@section('page_title', 'Detail Proyek')

@php
    $mColor = ['done' => '#22C55E', 'in_progress' => '#60A5FA'];
    $iColor = ['paid' => '#22C55E', 'unpaid' => '#F59E0B'];
@endphp

@section('content')
    <div style="display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:1.5rem;align-items:start;">
        <div>
            <div class="dash-card" style="margin-bottom:1.5rem;">
                <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;">
                    <div>
                        <div style="font-weight:800;font-size:1.1rem;">{{ $project->title }}</div>
                        <small style="color:var(--text-muted);font-family:monospace;">{{ $project->number }}</small>
                    </div>
                    <span style="font-size:0.8rem;font-weight:700;">{{ $project->statusLabel() }}</span>
                </div>
                <div style="height:12px;background:rgba(127,127,127,0.2);border-radius:999px;margin:1rem 0 0.4rem;overflow:hidden;">
                    <div style="height:100%;width:{{ (int) $project->progress }}%;background:var(--gold);"></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--text-muted);">
                    <span>Progres {{ (int) $project->progress }}%</span>
                    <span>
                        @if ($project->start_date) Mulai {{ $project->start_date->format('d M Y') }} @endif
                        @if ($project->due_date) &middot; Target {{ $project->due_date->format('d M Y') }} @endif
                    </span>
                </div>
                @if ($project->status === 'waiting_dp')
                    <div class="alert alert-info" style="margin-top:1rem;"><i class="fas fa-info-circle"></i> <span>Pengerjaan dimulai setelah invoice DP dibayar.</span></div>
                @endif
            </div>

            <div class="dash-card" style="margin-bottom:1.5rem;">
                <div style="font-weight:700;margin-bottom:0.8rem;">Tahapan</div>
                @forelse ($project->milestones as $m)
                    <div style="display:flex;gap:0.8rem;align-items:center;padding:0.6rem 0;border-bottom:1px solid rgba(127,127,127,0.15);">
                        <i class="fas {{ $m->status === 'done' ? 'fa-check-circle' : ($m->status === 'in_progress' ? 'fa-spinner' : 'fa-circle') }}" style="color:{{ $mColor[$m->status] ?? 'rgba(127,127,127,0.5)' }};"></i>
                        <span style="flex:1;">{{ $m->title }}</span>
                        <small style="color:var(--text-muted);">{{ $m->statusLabel() }}@if ($m->due_date) &middot; {{ $m->due_date->format('d M') }}@endif</small>
                    </div>
                @empty
                    <div style="color:var(--text-muted);">Belum ada tahapan.</div>
                @endforelse
            </div>

            <div class="dash-card">
                <div style="font-weight:700;margin-bottom:0.8rem;">Kabar proyek</div>
                @forelse ($updates as $u)
                    <div style="padding:0.7rem 0;border-bottom:1px solid rgba(127,127,127,0.15);">
                        <div style="white-space:pre-line;font-size:0.9rem;">{{ $u->body }}</div>
                        <small style="color:var(--text-muted);">{{ $u->user->name ?? 'Tim' }} &middot; @wib($u->created_at, 'd M Y H:i')</small>
                    </div>
                @empty
                    <div style="color:var(--text-muted);">Belum ada kabar.</div>
                @endforelse
            </div>
        </div>

        <div class="dash-card">
            <div style="font-weight:700;margin-bottom:0.8rem;">Invoice</div>
            <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:0.8rem;">Nilai kontrak @rupiah($project->contract_value) &middot; dibayar @rupiah($project->paidTotal())</div>
            @forelse ($project->invoices as $inv)
                <a href="{{ route('user.tech.invoice', $inv) }}" style="display:block;padding:0.7rem 0;border-bottom:1px solid rgba(127,127,127,0.15);color:inherit;text-decoration:none;">
                    <div style="display:flex;justify-content:space-between;gap:0.6rem;">
                        <strong style="font-size:0.88rem;">{{ $inv->typeLabel() }}</strong>
                        <strong>@rupiah($inv->amount)</strong>
                    </div>
                    <small style="font-family:monospace;color:var(--text-muted);">{{ $inv->number }}</small>
                    <small style="float:right;color:{{ $iColor[$inv->status] ?? '#EF4444' }};font-weight:700;">{{ $inv->isOverdue() ? 'Lewat jatuh tempo' : $inv->statusLabel() }}</small>
                </a>
            @empty
                <div style="color:var(--text-muted);">Belum ada invoice.</div>
            @endforelse
            @if ($project->quotation)
                <a href="{{ $project->quotation->publicUrl() }}" class="btn-secondary" style="margin-top:1rem;"><i class="fas fa-file-alt"></i> Penawaran {{ $project->quotation->number }}</a>
            @endif
        </div>
    </div>
@endsection