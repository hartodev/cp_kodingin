@extends('admin.layouts.app')

@section('title', 'Lead ' . $lead->number)
@section('page_title', 'Detail Konsultasi')

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.tech.leads.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    <div class="rv-toolbar-actions">
        @if ($wa = $lead->whatsappUrl('Halo ' . $lead->name . ', kami dari ' . (\App\Support\Rinova::brand('name') ?? config('app.name')) . ' menindaklanjuti permintaan ' . $lead->number . '.'))
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fab fa-whatsapp"></i> WhatsApp</a>
        @endif
        <form method="POST" action="{{ route('admin.tech.leads.quote', $lead) }}">
            @csrf
            <button type="submit" class="btn-primary"><i class="fas fa-file-invoice"></i> Buat penawaran</button>
        </form>
    </div>
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-user"></i> {{ $lead->number }}</div>
        <table class="rv-kv">
            <tr><th>Nama</th><td>{{ $lead->name }}</td></tr>
            <tr><th>Email</th><td>{{ $lead->email }} @if ($lead->user) <span class="rv-chip">punya akun</span> @endif</td></tr>
            <tr><th>WhatsApp</th><td class="rv-mono">{{ $lead->whatsapp ?: '-' }}</td></tr>
            <tr><th>Perusahaan</th><td>{{ $lead->company ?: '-' }}</td></tr>
            <tr><th>Layanan</th><td>{{ $lead->serviceLabel() }}</td></tr>
            <tr><th>Anggaran</th><td>{{ $lead->budgetLabel() }}</td></tr>
            <tr><th>Target</th><td>{{ $lead->timelineLabel() }}</td></tr>
            <tr><th>Masuk</th><td>@wib($lead->created_at, 'd M Y H:i') WIB</td></tr>
        </table>
        <div style="margin-top:1rem;"><strong>Kebutuhan</strong>
            <div style="white-space:pre-line;margin-top:0.4rem;">{{ $lead->description }}</div></div>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><i class="fas fa-edit"></i> Tindak lanjut</div>
            <form method="POST" action="{{ route('admin.tech.leads.update', $lead) }}">
                @csrf @method('PATCH')
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        @foreach (\App\Models\TechLead::STATUSES as $k => $v)
                            <option value="{{ $k }}" {{ $lead->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Penanggung jawab</label>
                    <select name="assigned_to" class="form-control">
                        <option value="">-</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" {{ (int) $lead->assigned_to === (int) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan internal</label>
                    <textarea name="admin_note" class="form-control" rows="4">{{ old('admin_note', $lead->admin_note) }}</textarea>
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-file-invoice"></i> Penawaran ({{ $lead->quotations->count() }})</div>
            @forelse ($lead->quotations as $q)
                <a class="rv-row" href="{{ route('admin.tech.quotations.show', $q) }}" style="display:flex;gap:0.6rem;align-items:center;padding:0.5rem 0;">
                    <span class="rv-mono">{{ $q->number }}</span>
                    <span style="flex:1;">{{ $q->title }}</span>
                    <strong>@rupiah($q->total)</strong>
                    <span class="status {{ $q->statusClass() }}">{{ $q->statusLabel() }}</span>
                </a>
            @empty
                <div class="rv-muted">Belum ada penawaran.</div>
            @endforelse
        </div>
    </div>
</div>

@endsection