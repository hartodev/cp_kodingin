@extends('admin.layouts.app')

@section('title', 'Audit Log #' . $log->id)
@section('page_title', 'Detail Audit Log')

@php
    $bad = ($log->status ?? 200) >= 400;
    $json = $log->properties ? json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
@endphp

@section('content')

<div class="rv-toolbar">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.audit-logs.index') }}" class="btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-info-circle"></i> Catatan #{{ $log->id }}</div>
        <table class="rv-kv">
            <tr><th>Waktu</th><td>@wib($log->created_at, 'l, d F Y H:i:s') WIB</td></tr>
            <tr><th>Oleh</th><td>{{ $log->user->name ?? 'Sistem / tamu' }} @if ($log->user) <span class="rv-muted">{{ $log->user->email }}</span> @endif</td></tr>
            <tr><th>Aksi</th><td><code>{{ $log->action }}</code></td></tr>
            <tr><th>Keterangan</th><td>{{ $log->description ?: '-' }}</td></tr>
            <tr><th>Status</th><td>
                @if ($log->status)
                    <span class="status {{ $bad ? 'inactive' : 'verified' }}">{{ $log->status }} {{ $bad ? 'gagal' : 'berhasil' }}</span>
                @else - @endif
            </td></tr>
            <tr><th>Metode</th><td>{{ $log->method ?: '-' }}</td></tr>
            <tr><th>Rute</th><td><code>{{ $log->route ?: '-' }}</code></td></tr>
            <tr><th>URL</th><td class="rv-break">{{ $log->url ?: '-' }}</td></tr>
            <tr><th>Subjek</th><td>
                @if ($log->subject_type)
                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                    @if ($subject === null) <span class="rv-chip">sudah tidak ada</span> @endif
                @else - @endif
            </td></tr>
            <tr><th>IP</th><td class="rv-mono">{{ $log->ip ?: '-' }}</td></tr>
            <tr><th>Browser</th><td class="rv-break rv-muted">{{ $log->user_agent ?: '-' }}</td></tr>
        </table>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><i class="fas fa-code"></i> Data yang dikirim</div>
            @if ($json)
                <pre class="rv-json">{{ $json }}</pre>
                <div class="rv-hint">Password, token, dan kunci rahasia tidak pernah disimpan (tampil sebagai [disembunyikan]).</div>
            @else
                <div class="rv-muted">Tidak ada data tambahan.</div>
            @endif
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-stream"></i> Aktivitas lain akun ini (30 menit sekitar)</div>
            <div class="rv-list">
                @forelse ($related as $item)
                    <a class="rv-row" href="{{ route('admin.audit-logs.show', $item) }}">
                        <span class="rv-dot-status {{ ($item->status ?? 200) >= 400 ? 'is-bad' : 'is-ok' }}"></span>
                        <span class="rv-row-main">
                            <strong class="rv-ellipsis">{{ $item->description ?: $item->action }}</strong>
                            <small>@wib($item->created_at, 'H:i:s') &middot; {{ $item->action }}</small>
                        </span>
                    </a>
                @empty
                    <div class="rv-muted" style="padding:0.5rem 0;">Tidak ada.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection