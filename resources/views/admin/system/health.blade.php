@extends('admin.layouts.app')

@section('title', 'Kesehatan Sistem')
@section('page_title', 'Kesehatan Sistem')

@section('content')
@php
    $cls = ['OK' => 'verified', 'AWAS' => 'pending', 'GAGAL' => 'inactive'];
    $groups = collect($rows)->groupBy('group');
@endphp

<div class="data-section">
    <div class="section-header">
        <div class="section-title">
            <div class="section-icon"><i class="fas fa-heartbeat"></i></div>
            Ringkasan
        </div>
        <a href="{{ route('admin.system.health') }}" class="btn-secondary"><i class="fas fa-sync-alt"></i> Periksa ulang</a>
    </div>
    <p>
        <span class="status verified">OK {{ $summary['ok'] }}</span>
        <span class="status pending">Awas {{ $summary['warn'] }}</span>
        <span class="status inactive">Gagal {{ $summary['fail'] }}</span>
    </p>
    <p class="rv-muted">
        Kunci Midtrans dan Digiflazz tidak pernah ditampilkan di sini. Untuk mengisi atau mengganti kunci, jalankan skrip konfigurasi di server.
        Sama dengan perintah <code>php artisan rinova:health</code>.
    </p>
</div>

@foreach ($groups as $group => $items)
<div class="data-section">
    <div class="section-header">
        <div class="section-title">{{ $group }}</div>
    </div>
    <div class="table-responsive">
        <table>
            <thead><tr><th style="width:90px">Status</th><th>Pemeriksaan</th><th>Keterangan</th></tr></thead>
            <tbody>
            @foreach ($items as $r)
                <tr>
                    <td><span class="status {{ $cls[$r['status']] ?? 'draft' }}">{{ $r['status'] }}</span></td>
                    <td>{{ $r['name'] }}</td>
                    <td>{{ $r['detail'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endforeach
@endsection