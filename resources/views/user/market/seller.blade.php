@extends('user.layouts.app')
@section('title', 'Toko Saya')
@section('page_title', 'Toko ' . $seller->store_name)

@section('content')
    @if ($seller->status === 'suspended')
        <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-ban"></i> <span>Toko dibekukan: {{ $seller->admin_note ?: 'hubungi admin.' }} Produk tidak tayang sementara.</span></div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1.5rem;">
        @foreach ([['Saldo', $stats['balance'], 'fa-wallet'], ['Bisa ditarik', $stats['available'], 'fa-hand-holding-usd'], ['Pendapatan', $stats['revenue'], 'fa-chart-line']] as [$label, $val, $icon])
            <div class="dash-card"><small style="color:var(--text-muted);"><i class="fas {{ $icon }}"></i> {{ $label }}</small>
                <div style="font-weight:900;font-size:1.3rem;">@rupiah($val)</div></div>
        @endforeach
        <div class="dash-card"><small style="color:var(--text-muted);"><i class="fas fa-shopping-bag"></i> Terjual</small>
            <div style="font-weight:900;font-size:1.3rem;">{{ $stats['sales'] }}</div></div>
    </div>

    <div class="dash-card" style="margin-bottom:1.5rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
            <strong>Produk</strong>
            @if ($seller->isApproved())
                <a href="{{ route('user.market.seller.products.create') }}" class="btn-primary"><i class="fas fa-plus"></i> Produk baru</a>
            @endif
        </div>
        @forelse ($products as $p)
            <div style="display:flex;align-items:center;gap:1rem;padding:0.7rem 0;border-bottom:1px solid rgba(127,127,127,0.18);">
                <span style="flex:1;min-width:0;">
                    <strong style="display:block;">{{ $p->title }}</strong>
                    <small style="color:var(--text-muted);">{{ $p->statusLabel() }} &middot; @rupiah($p->price) &middot; terjual {{ $p->sales_count }}
                        @if ($p->status === 'rejected' && $p->review_note) &middot; <span style="color:#EF4444;">{{ $p->review_note }}</span> @endif</small>
                </span>
                @if ($seller->isApproved())
                    <a href="{{ route('user.market.seller.products.edit', $p) }}" class="btn-secondary"><i class="fas fa-edit"></i></a>
                    @if ($p->status !== 'archived')
                        <form method="POST" action="{{ route('user.market.seller.products.archive', $p) }}" onsubmit="return confirm('Arsipkan produk ini?');">@csrf
                            <button type="submit" class="btn-secondary" title="Arsipkan"><i class="fas fa-archive"></i></button></form>
                    @endif
                @endif
            </div>
        @empty
            <div style="color:var(--text-muted);">Belum ada produk.</div>
        @endforelse
    </div>

    <div class="dash-card" style="margin-bottom:1.5rem;">
        <strong style="display:block;margin-bottom:0.4rem;">Tarik saldo</strong>
        <small style="display:block;color:var(--text-muted);margin-bottom:0.8rem;">Ke {{ $seller->bank_name }} {{ $seller->bank_account_no }} a.n. {{ $seller->bank_account_name }}.
            Minimal @rupiah($minimum). Bisa ditarik sekarang @rupiah($stats['available']).</small>
        @if ($seller->isApproved())
            <form method="POST" action="{{ route('user.market.withdrawals.store') }}" style="display:flex;gap:0.6rem;flex-wrap:wrap;margin-bottom:1rem;">
                @csrf
                <input type="number" name="amount" class="form-control" min="{{ $minimum }}" max="{{ max($minimum, $stats['available']) }}" step="1000"
                    value="{{ old('amount', $stats['available']) }}" style="max-width:200px;" required>
                <button type="submit" class="btn-primary" {{ $stats['available'] < $minimum ? 'disabled' : '' }}><i class="fas fa-hand-holding-usd"></i> Ajukan penarikan</button>
            </form>
        @endif
        @foreach ($withdrawals as $wd)
            <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;padding:0.5rem 0;border-bottom:1px solid rgba(127,127,127,0.15);font-size:0.88rem;">
                <span><span style="font-family:monospace;">{{ $wd->number }}</span> &middot; @rupiah($wd->amount)<br>
                    <small style="color:var(--text-muted);">{{ $wd->statusLabel() }} &middot; @wib($wd->created_at, 'd M Y H:i')
                        @if ($wd->transfer_ref) &middot; ref {{ $wd->transfer_ref }} @endif @if ($wd->admin_note) &middot; {{ $wd->admin_note }} @endif</small></span>
                @if ($wd->status === 'requested')
                    <form method="POST" action="{{ route('user.market.withdrawals.cancel', $wd) }}" onsubmit="return confirm('Batalkan penarikan ini?');">@csrf
                        <button type="submit" class="btn-secondary">Batal</button></form>
                @endif
            </div>
        @endforeach
    </div>

    <div class="dash-card">
        <strong style="display:block;margin-bottom:0.8rem;">Mutasi saldo</strong>
        @forelse ($ledger as $l)
            <div style="display:flex;justify-content:space-between;gap:1rem;padding:0.5rem 0;border-bottom:1px solid rgba(127,127,127,0.15);font-size:0.88rem;">
                <span>{{ $l->description }}<br><small style="color:var(--text-muted);">@wib($l->created_at, 'd M Y H:i')
                    @if ($l->type === 'credit' && $l->available_at && $l->available_at->isFuture()) &middot; bisa ditarik @wib($l->available_at, 'd M') @endif</small></span>
                <strong style="color:{{ $l->type === 'credit' ? '#22C55E' : '#EF4444' }};white-space:nowrap;">{{ $l->type === 'credit' ? '+' : '-' }}@rupiah($l->amount)</strong>
            </div>
        @empty
            <div style="color:var(--text-muted);">Belum ada mutasi.</div>
        @endforelse
    </div>
@endsection