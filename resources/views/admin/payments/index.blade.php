@extends('admin.layouts.app')

@section('title', 'Pembayaran')
@section('page_title', 'Pembayaran')

@php
    $hasFilter = collect($filters)->filter()->isNotEmpty();
    $lineNames = collect(\App\Support\Rinova::lines())->mapWithKeys(fn($l, $k) => [($l['key'] ?? $k) => $l['name'] ?? $k])->all();
@endphp

@section('content')

@if (! $gateway['configured'])
    <div class="alert alert-danger" style="margin-bottom:1.2rem;">
        <i class="fas fa-plug"></i>
        <span>Midtrans belum dikonfigurasi. Jalankan <code>bash ~/Rinova_W4-1_midtrans.sh</code> di server untuk mengisi kunci ke .env.</span>
    </div>
@elseif (! $gateway['key_ok'])
    <div class="alert alert-danger" style="margin-bottom:1.2rem;">
        <i class="fas fa-exclamation-triangle"></i>
        <span>Kunci Midtrans tidak cocok dengan mode {{ $gateway['mode'] }} (kunci Sandbox diawali "SB-").</span>
    </div>
@endif

<div class="rv-kpis">
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-wallet"></i></span>
        <span class="rv-kpi-label">Lunas 30 hari</span>
        <strong class="rv-kpi-value">@rupiah($summary['paid_total'])</strong>
        <small>{{ $summary['paid_count'] }} transaksi</small>
    </div>
    <a class="rv-kpi {{ $summary['pending'] ? 'is-warn' : '' }}" href="{{ route('admin.payments.index', ['status' => 'pending']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-hourglass-half"></i></span>
        <span class="rv-kpi-label">Menunggu dibayar</span>
        <strong class="rv-kpi-value">{{ $summary['pending'] }}</strong>
        <small>QR masih aktif</small>
    </a>
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-times-circle"></i></span>
        <span class="rv-kpi-label">Tidak jadi (30 hari)</span>
        <strong class="rv-kpi-value">{{ $summary['failed'] }}</strong>
        <small>kedaluwarsa / gagal / batal</small>
    </div>
    <div class="rv-kpi {{ $gateway['configured'] && $gateway['key_ok'] ? '' : 'is-alert' }}">
        <span class="rv-kpi-icon"><i class="fas fa-qrcode"></i></span>
        <span class="rv-kpi-label">Midtrans QRIS</span>
        <strong class="rv-kpi-value">{{ $gateway['mode'] }}</strong>
        <small>{{ $gateway['configured'] ? ($gateway['key_ok'] ? 'kunci terpasang' : 'kunci tidak cocok') : 'belum dikonfigurasi' }}</small>
    </div>
</div>

<div class="rv-two" style="margin-bottom:1.5rem;">
    <div class="card">
        <div class="card-header"><i class="fas fa-link"></i> Notification URL (isi di dashboard Midtrans)</div>
        <input type="text" class="form-control rv-mono" readonly value="{{ $gateway['notify_url'] }}" onclick="this.select()">
        <div class="rv-hint">Midtrans Dashboard &rarr; Settings &rarr; Configuration &rarr; Payment Notification URL. Harus HTTPS dan bisa diakses dari internet.</div>
    </div>
    @can('keuangan.kelola')
        @if ($gateway['mode'] === 'Sandbox')
            <div class="card">
                <div class="card-header"><i class="fas fa-vial"></i> Uji QRIS (Sandbox)</div>
                <form method="POST" action="{{ route('admin.payments.test') }}" class="rv-filter">
                    @csrf
                    <input type="number" name="amount" class="form-control" min="1000" max="1000000" step="1000" value="{{ old('amount', 10000) }}" required>
                    <select name="line" class="form-control">
                        @foreach (\App\Services\Payment\PaymentService::LINES as $line)
                            <option value="{{ $line }}">{{ $lineNames[$line] ?? $line }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-primary" {{ $gateway['configured'] ? '' : 'disabled' }}><i class="fas fa-qrcode"></i> Buat QR uji</button>
                </form>
                <div class="rv-hint">Membuat tagihan uji atas nama kamu, lalu bayar lewat QRIS Simulator Midtrans. Tidak ada uang sungguhan.</div>
            </div>
        @endif
    @endcan
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.payments.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari nomor, order id, keterangan, nama..." value="{{ $filters['q'] }}">
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            @foreach (\App\Models\Payment::STATUS_LABELS as $key => $label)
                <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <select name="line" class="form-control">
            <option value="">Semua lini</option>
            @foreach (\App\Services\Payment\PaymentService::LINES as $line)
                <option value="{{ $line }}" {{ $filters['line'] === $line ? 'selected' : '' }}>{{ $lineNames[$line] ?? $line }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" class="form-control rv-date" value="{{ $filters['dari'] }}" title="Dari tanggal (WIB)">
        <input type="date" name="sampai" class="form-control rv-date" value="{{ $filters['sampai'] }}" title="Sampai tanggal (WIB)">
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.payments.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
    </form>
</div>

<div class="data-section">
    <div class="section-header">
        <div class="section-title">
            <div class="section-icon"><i class="fas fa-receipt"></i></div>
            Daftar pembayaran
            <span class="rv-muted">({{ number_format($payments->total(), 0, ',', '.') }})</span>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:150px;">Waktu (WIB)</th>
                    <th>Nomor</th>
                    <th>Pembayar</th>
                    <th>Keterangan</th>
                    <th style="width:130px;">Nominal</th>
                    <th style="width:120px;">Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td class="rv-muted">
                            @wib($payment->created_at, 'd M Y')<br>
                            <strong class="rv-mono">@wib($payment->created_at, 'H:i:s')</strong>
                        </td>
                        <td>
                            <strong class="rv-mono">{{ $payment->number }}</strong>
                            <div class="rv-muted">{{ $lineNames[$payment->line] ?? $payment->line }} &middot; {{ $payment->purposeLabel() }}</div>
                        </td>
                        <td>
                            <strong>{{ $payment->user->name ?? '-' }}</strong>
                            <div class="rv-muted">{{ $payment->user->email ?? '' }}</div>
                        </td>
                        <td>{{ $payment->description }}</td>
                        <td><strong>@rupiah($payment->total())</strong></td>
                        <td><span class="status {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span></td>
                        <td><a href="{{ route('admin.payments.show', $payment) }}" class="action-btn" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state"><i class="fas fa-receipt"></i><p>{{ $hasFilter ? 'Tidak ada pembayaran yang cocok dengan filter.' : 'Belum ada pembayaran.' }}</p></div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($payments->hasPages())
        <div class="pagination">{{ $payments->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection