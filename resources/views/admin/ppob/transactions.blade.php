@extends('admin.layouts.app')

@section('title', 'Transaksi PPOB')
@section('page_title', 'Rinova Pay - Transaksi')

@php $hasFilter = collect($filters)->filter()->isNotEmpty(); @endphp

@section('content')

<div class="rv-kpis">
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-check-circle"></i></span>
        <span class="rv-kpi-label">Berhasil 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['success_total'])</strong>
        <small>{{ $summary['success_count'] }} transaksi</small>
    </div>
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-coins"></i></span>
        <span class="rv-kpi-label">Margin 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['success_margin'])</strong>
        <small>harga jual - modal Digiflazz</small>
    </div>
    <a class="rv-kpi {{ $summary['processing'] ? 'is-warn' : '' }}" href="{{ route('admin.ppob.transactions.index', ['status' => 'processing']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-hourglass-half"></i></span>
        <span class="rv-kpi-label">Sedang diproses</span>
        <strong class="rv-kpi-value">{{ $summary['processing'] }}</strong>
        <small>sudah dibayar, belum final</small>
    </a>
    <a class="rv-kpi {{ $summary['refund_needed'] ? 'is-alert' : '' }}" href="{{ route('admin.ppob.transactions.index', ['refund' => 'needed']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-undo"></i></span>
        <span class="rv-kpi-label">Perlu refund</span>
        <strong class="rv-kpi-value">{{ $summary['refund_needed'] }}</strong>
        <small>gagal setelah dibayar</small>
    </a>
</div>

<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header"><i class="fas fa-link"></i> Webhook URL (isi di dashboard Digiflazz, pakai secret)</div>
    <input type="text" class="form-control rv-mono" readonly value="{{ $webhookUrl }}" onclick="this.select()">
    <div class="rv-hint">Secret yang sama disimpan sebagai DIGIFLAZZ_WEBHOOK_SECRET di .env server. Tanpa webhook, status tetap dicek otomatis tiap menit.</div>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.ppob.transactions.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari nomor, ref, nomor tujuan, SKU, nama..." value="{{ $filters['q'] }}">
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            @foreach (\App\Models\PpobTransaction::STATUS_LABELS as $k => $v)
                <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <select name="refund" class="form-control">
            <option value="">Refund: semua</option>
            <option value="needed" {{ $filters['refund'] === 'needed' ? 'selected' : '' }}>Perlu refund</option>
            <option value="done" {{ $filters['refund'] === 'done' ? 'selected' : '' }}>Sudah refund</option>
        </select>
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.ppob.transactions.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
    </form>
</div>

<div class="data-section">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:140px;">Waktu (WIB)</th>
                    <th>Transaksi</th>
                    <th>Pembeli</th>
                    <th style="width:120px;">Harga</th>
                    <th style="width:170px;">Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="rv-muted">@wib($tx->created_at, 'd M Y')<br><strong class="rv-mono">@wib($tx->created_at, 'H:i:s')</strong></td>
                        <td>
                            <strong>{{ $tx->product_name }}</strong>
                            <div class="rv-muted"><span class="rv-mono">{{ $tx->customer_no }}</span> &middot; {{ $tx->number }}</div>
                        </td>
                        <td><strong>{{ $tx->user->name ?? '-' }}</strong><div class="rv-muted">{{ $tx->user->email ?? '' }}</div></td>
                        <td><strong>@rupiah($tx->sell_price)</strong><div class="rv-muted">modal @rupiah($tx->provider_price ?? $tx->base_price)</div></td>
                        <td><span class="status {{ $tx->statusClass() }}">{{ $tx->statusLabel() }}</span></td>
                        <td><a href="{{ route('admin.ppob.transactions.show', $tx) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-exchange-alt"></i><p>{{ $hasFilter ? 'Tidak ada transaksi yang cocok.' : 'Belum ada transaksi PPOB.' }}</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($transactions->hasPages())
        <div class="pagination">{{ $transactions->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection