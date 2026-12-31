@extends('admin.layouts.app')

@section('title', 'Penawaran ' . $q->number)
@section('page_title', 'Detail Penawaran')

@php
    $waPhone = $q->lead?->whatsappUrl('Halo ' . $q->client_name . ', berikut penawaran ' . $q->number . ' "' . $q->title . '": ' . $q->publicUrl());
@endphp

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.tech.quotations.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    <div class="rv-toolbar-actions">
        @if ($q->isEditable())
            <a href="{{ route('admin.tech.quotations.edit', $q) }}" class="btn-secondary"><i class="fas fa-edit"></i> Ubah</a>
        @endif
        @if ($q->status === 'draft')
            <form method="POST" action="{{ route('admin.tech.quotations.send', $q) }}">
                @csrf
                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i> Tandai terkirim</button>
            </form>
            <form method="POST" action="{{ route('admin.tech.quotations.destroy', $q) }}" onsubmit="return confirm('Hapus draft ini?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-secondary"><i class="fas fa-trash"></i> Hapus</button>
            </form>
        @endif
    </div>
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-file-invoice"></i> {{ $q->number }} <span class="status {{ $q->statusClass() }}" style="margin-left:auto;">{{ $q->statusLabel() }}</span></div>
        <table class="rv-kv">
            <tr><th>Judul</th><td>{{ $q->title }}</td></tr>
            <tr><th>Klien</th><td>{{ $q->client_name }} @if ($q->client_company) &middot; {{ $q->client_company }} @endif<div class="rv-muted">{{ $q->client_email }}</div></td></tr>
            <tr><th>Lead</th><td>@if ($q->lead) <a href="{{ route('admin.tech.leads.show', $q->lead) }}">{{ $q->lead->number }}</a> @else - @endif</td></tr>
            <tr><th>Berlaku</th><td>{{ $q->valid_until ? $q->valid_until->format('d M Y') : '-' }}</td></tr>
            <tr><th>Dikirim</th><td>@if ($q->sent_at) @wib($q->sent_at, 'd M Y H:i') WIB @else - @endif</td></tr>
            <tr><th>Tanggapan</th><td>@if ($q->responded_at) @wib($q->responded_at, 'd M Y H:i') WIB @if ($q->response_note) &middot; "{{ $q->response_note }}" @endif @else - @endif</td></tr>
            <tr><th>Akun klien</th><td>{{ $q->user->name ?? '-' }}</td></tr>
            @php $rvProject = \App\Models\TechProject::where('tech_quotation_id', $q->id)->first(); @endphp
            <tr><th>Proyek</th><td>@if ($rvProject) <a href="{{ route('admin.tech.projects.show', $rvProject) }}">{{ $rvProject->number }}</a> &middot; {{ $rvProject->statusLabel() }} @else - @endif</td></tr>
            <tr><th>Dibuat oleh</th><td>{{ $q->creator->name ?? '-' }}</td></tr>
        </table>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-share-alt"></i> Bagikan ke klien</div>
        @if ($q->status === 'draft')
            <p class="rv-muted">Link aktif setelah penawaran ditandai terkirim.</p>
        @else
            <input type="text" class="form-control rv-mono" readonly value="{{ $q->publicUrl() }}" onclick="this.select()">
            <div style="display:flex;gap:0.6rem;margin-top:0.8rem;flex-wrap:wrap;">
                <a href="{{ $q->publicUrl() }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fas fa-external-link-alt"></i> Buka</a>
                @if ($waPhone)
                    <a href="{{ $waPhone }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fab fa-whatsapp"></i> Kirim via WhatsApp</a>
                @endif
                <a href="mailto:{{ $q->client_email }}?subject={{ rawurlencode('Penawaran ' . $q->number) }}&body={{ rawurlencode($q->publicUrl()) }}" class="btn-secondary"><i class="fas fa-envelope"></i> Email</a>
            </div>
            <div class="rv-hint">Link ini rahasia. Klien menyetujui dengan masuk memakai {{ $q->client_email }}.</div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="fas fa-list"></i> Rincian</div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Item</th><th style="width:100px;">Jumlah</th><th style="width:150px;">Harga</th><th style="width:150px;">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($q->items as $item)
                    <tr><td>{{ $item->description }}</td><td>{{ $item->qty }} {{ $item->unit }}</td><td>@rupiah($item->unit_price)</td><td>@rupiah($item->amount)</td></tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3" style="text-align:right;">Subtotal</td><td>@rupiah($q->subtotal)</td></tr>
                @if ($q->discount) <tr><td colspan="3" style="text-align:right;">Diskon</td><td>-@rupiah($q->discount)</td></tr> @endif
                @if ($q->tax_percent) <tr><td colspan="3" style="text-align:right;">Pajak {{ $q->tax_percent }}%</td><td>@rupiah($q->tax)</td></tr> @endif
                <tr><td colspan="3" style="text-align:right;"><strong>Total</strong></td><td><strong>@rupiah($q->total)</strong></td></tr>
                <tr><td colspan="3" style="text-align:right;" class="rv-muted">DP {{ $q->dp_percent }}%</td><td class="rv-muted">@rupiah($q->dpAmount())</td></tr>
            </tfoot>
        </table>
    </div>
</div>

@endsection