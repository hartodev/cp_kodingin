@extends('admin.layouts.app')

@section('title', 'Proyek ' . $project->number)
@section('page_title', 'Detail Proyek')

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.tech.projects.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    <div class="rv-toolbar-actions">
        @if ($project->quotation)
            <a href="{{ route('admin.tech.quotations.show', $project->quotation) }}" class="btn-secondary"><i class="fas fa-file-invoice"></i> {{ $project->quotation->number }}</a>
        @endif
    </div>
</div>

<div class="rv-two">
    <div>
        <div class="card">
            <div class="card-header"><i class="fas fa-tasks"></i> {{ $project->number }} <span class="status {{ $project->statusClass() }}" style="margin-left:auto;">{{ $project->statusLabel() }}</span></div>
            <div style="height:12px;background:rgba(127,127,127,0.25);border-radius:999px;overflow:hidden;margin-bottom:0.4rem;"><div style="height:100%;width:{{ (int) $project->progress }}%;background:var(--gold-pure, #F4C430);"></div></div>
            <div class="rv-muted" style="margin-bottom:1rem;">Progres {{ (int) $project->progress }}% &middot; klien {{ $project->user->name ?? '-' }} ({{ $project->user->email ?? '-' }})</div>

            <form method="POST" action="{{ route('admin.tech.projects.update', $project) }}">
                @csrf @method('PUT')
                <div class="form-group"><label class="form-label">Judul</label>
                    <input type="text" name="title" class="form-control" required maxlength="191" value="{{ old('title', $project->title) }}"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group"><label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            @foreach (\App\Models\TechProject::STATUSES as $k => $v)
                                <option value="{{ $k }}" {{ $project->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select></div>
                    <div class="form-group"><label class="form-label">Penanggung jawab</label>
                        <select name="manager_id" class="form-control">
                            <option value="">-</option>
                            @foreach ($staff as $s)
                                <option value="{{ $s->id }}" {{ (int) $project->manager_id === (int) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select></div>
                    <div class="form-group"><label class="form-label">Mulai</label>
                        <input type="date" name="start_date" class="form-control" value="{{ $project->start_date?->format('Y-m-d') }}"></div>
                    <div class="form-group"><label class="form-label">Target selesai</label>
                        <input type="date" name="due_date" class="form-control" value="{{ $project->due_date?->format('Y-m-d') }}"></div>
                </div>
                <div class="form-group"><label class="form-label">Catatan internal</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $project->notes) }}</textarea></div>
                <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan proyek</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-list-ol"></i> Tahapan</div>
            @foreach ($project->milestones as $m)
                <div class="rv-filter" style="margin-bottom:0.5rem;flex-wrap:nowrap;">
                    <span style="flex:1;">{{ $m->title }} @if ($m->due_date) <span class="rv-muted">&middot; {{ $m->due_date->format('d M') }}</span> @endif</span>
                    <form method="POST" action="{{ route('admin.tech.milestones.status', $m) }}">
                        @csrf @method('PATCH')
                        <select name="status" class="form-control" style="max-width:140px;padding:0.3rem;" onchange="this.form.submit()">
                            @foreach (\App\Models\TechMilestone::STATUSES as $k => $v)
                                <option value="{{ $k }}" {{ $m->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </form>
                    <form method="POST" action="{{ route('admin.tech.milestones.destroy', $m) }}" onsubmit="return confirm('Hapus tahapan ini?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="action-btn" title="Hapus"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            @endforeach
            <form method="POST" action="{{ route('admin.tech.projects.milestones.store', $project) }}" class="rv-filter" style="margin-top:0.8rem;">
                @csrf
                <input type="text" name="title" class="form-control" required maxlength="191" placeholder="Tahapan baru">
                <input type="date" name="due_date" class="form-control rv-date">
                <button type="submit" class="btn-secondary"><i class="fas fa-plus"></i> Tambah</button>
            </form>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><i class="fas fa-file-invoice-dollar"></i> Invoice</div>
            <div class="rv-muted" style="margin-bottom:0.8rem;">Kontrak @rupiah($project->contract_value) &middot; lunas @rupiah($project->paidTotal()) &middot; belum ditagih @rupiah($project->unbilled())</div>
            @forelse ($project->invoices as $inv)
                <div style="padding:0.7rem 0;border-bottom:1px solid rgba(127,127,127,0.15);">
                    <div class="rv-filter" style="flex-wrap:nowrap;">
                        <span style="flex:1;"><strong>{{ $inv->typeLabel() }}</strong> <span class="rv-mono rv-muted">{{ $inv->number }}</span></span>
                        <strong>@rupiah($inv->amount)</strong>
                        <span class="status {{ $inv->statusClass() }}">{{ $inv->isOverdue() ? 'Lewat tempo' : $inv->statusLabel() }}</span>
                    </div>
                    @if ($inv->status === 'paid')
                        <div class="rv-muted">Lunas @wib($inv->paid_at, 'd M Y H:i') &middot; {{ $inv->paid_via }} {{ $inv->paid_note ? '- ' . $inv->paid_note : '' }}</div>
                    @elseif ($inv->status === 'unpaid')
                        <form method="POST" action="{{ route('admin.tech.invoices.paid', $inv) }}" class="rv-filter" style="margin-top:0.5rem;">
                            @csrf
                            <input type="text" name="paid_note" class="form-control" maxlength="255" required placeholder="Bukti transfer manual">
                            <button type="submit" class="btn-secondary"><i class="fas fa-check"></i> Tandai lunas</button>
                        </form>
                        <form method="POST" action="{{ route('admin.tech.invoices.cancel', $inv) }}" onsubmit="return confirm('Batalkan invoice ini?');" style="margin-top:0.4rem;">
                            @csrf
                            <button type="submit" class="btn-secondary" style="font-size:0.8rem;padding:0.3rem 0.6rem;"><i class="fas fa-times"></i> Batalkan</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="rv-muted">Belum ada invoice.</div>
            @endforelse

            <form method="POST" action="{{ route('admin.tech.projects.invoices.store', $project) }}" style="margin-top:1rem;">
                @csrf
                <div class="rv-filter">
                    <select name="type" class="form-control" style="max-width:170px;" onchange="this.form.amount.disabled = this.value === 'final';">
                        <option value="final">Pelunasan (sisa @rupiah($project->unbilled()))</option>
                        <option value="other">Tagihan lain</option>
                        <option value="dp">DP</option>
                    </select>
                    <input type="number" name="amount" class="form-control" min="1000" placeholder="Nominal" disabled style="max-width:140px;">
                    <input type="text" name="title" class="form-control" maxlength="191" placeholder="Keterangan (opsional)">
                    <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Buat invoice</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-comment-dots"></i> Kabar proyek</div>
            <form method="POST" action="{{ route('admin.tech.projects.updates.store', $project) }}" style="margin-bottom:1rem;">
                @csrf
                <textarea name="body" class="form-control" rows="3" required maxlength="5000" placeholder="Contoh: Halaman login dan dashboard sudah bisa dicoba di link staging."></textarea>
                <label style="display:flex;gap:0.5rem;align-items:center;margin:0.5rem 0;font-size:0.88rem;">
                    <input type="checkbox" name="visible_to_client" value="1" checked> Tampilkan ke klien (dan kirim notifikasi)
                </label>
                <button type="submit" class="btn-secondary"><i class="fas fa-paper-plane"></i> Kirim kabar</button>
            </form>
            @forelse ($updates as $u)
                <div style="padding:0.6rem 0;border-bottom:1px solid rgba(127,127,127,0.15);">
                    <div style="white-space:pre-line;">{{ $u->body }}</div>
                    <small class="rv-muted">{{ $u->user->name ?? '-' }} &middot; @wib($u->created_at, 'd M Y H:i') @unless ($u->visible_to_client) &middot; <span class="rv-chip">internal</span> @endunless</small>
                </div>
            @empty
                <div class="rv-muted">Belum ada kabar.</div>
            @endforelse
        </div>
    </div>
</div>

@endsection