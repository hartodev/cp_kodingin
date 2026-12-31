@extends('admin.layouts.app')

@section('title', 'Seller ' . $seller->store_name)
@section('page_title', 'Detail Seller')

@section('content')

<div class="rv-toolbar">
    <a href="{{ route('admin.market.sellers.index') }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
</div>

<div class="rv-two">
    <div class="card">
        <div class="card-header"><i class="fas fa-store"></i> {{ $seller->store_name }} <span class="status {{ $seller->statusClass() }}" style="margin-left:auto;">{{ $seller->statusLabel() }}</span></div>
        <table class="rv-kv">
            <tr><th>Pemilik</th><td>{{ $seller->user->name ?? '-' }} <span class="rv-muted">{{ $seller->user->email ?? '' }}</span></td></tr>
            <tr><th>WhatsApp</th><td class="rv-mono">{{ $seller->phone ?: '-' }}</td></tr>
            <tr><th>Rekening</th><td>{{ $seller->bank_name }} <span class="rv-mono">{{ $seller->bank_account_no }}</span> a.n. {{ $seller->bank_account_name }}</td></tr>
            <tr><th>Tentang</th><td style="white-space:pre-line;">{{ $seller->description ?: '-' }}</td></tr>
            <tr><th>Komisi</th><td>{{ \App\Services\Market\MarketService::commissionPercent($seller) }}% {{ $seller->commission_percent === null ? '(umum)' : '(khusus)' }}</td></tr>
            <tr><th>Saldo</th><td>@rupiah($seller->balance()) <span class="rv-muted">(bisa ditarik @rupiah($seller->availableBalance()))</span></td></tr>
            <tr><th>Catatan</th><td>{{ $seller->admin_note ?: '-' }}</td></tr>
        </table>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><i class="fas fa-user-check"></i> Verifikasi</div>
            <form method="POST" action="{{ route('admin.market.sellers.review', $seller) }}">
                @csrf
                <div class="form-group"><label class="form-label">Komisi khusus (%, kosongkan = umum)</label>
                    <input type="number" name="commission_percent" class="form-control" min="0" max="100" value="{{ $seller->commission_percent }}"></div>
                <div class="form-group"><label class="form-label">Catatan (wajib bila ditolak / dibekukan)</label>
                    <input type="text" name="admin_note" class="form-control" maxlength="255" value="{{ old('admin_note') }}"></div>
                <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                    <button type="submit" name="action" value="approve" class="btn-primary"><i class="fas fa-check"></i> Setujui / aktifkan</button>
                    <button type="submit" name="action" value="reject" class="btn-secondary"><i class="fas fa-times"></i> Tolak</button>
                    <button type="submit" name="action" value="suspend" class="btn-secondary"><i class="fas fa-ban"></i> Bekukan</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-box"></i> Produk ({{ $seller->products->count() }})</div>
            @forelse ($seller->products as $p)
                <a class="rv-row" href="{{ route('admin.market.products.show', $p) }}" style="display:flex;gap:0.6rem;padding:0.4rem 0;">
                    <span style="flex:1;">{{ $p->title }}</span><strong>@rupiah($p->price)</strong>
                    <span class="status {{ $p->statusClass() }}">{{ $p->statusLabel() }}</span>
                </a>
            @empty
                <div class="rv-muted">Belum ada produk.</div>
            @endforelse
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-exchange-alt"></i> Mutasi saldo</div>
            @forelse ($ledger as $l)
                <div class="rv-filter" style="flex-wrap:nowrap;padding:0.3rem 0;">
                    <span style="flex:1;" class="rv-muted">@wib($l->created_at, 'd M H:i') &middot; {{ $l->description }}</span>
                    <strong style="color:{{ $l->type === 'credit' ? '#22C55E' : '#EF4444' }};">{{ $l->type === 'credit' ? '+' : '-' }}@rupiah($l->amount)</strong>
                </div>
            @empty
                <div class="rv-muted">Belum ada mutasi.</div>
            @endforelse
        </div>
    </div>
</div>

@endsection