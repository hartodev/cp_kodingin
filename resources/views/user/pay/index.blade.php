@extends('user.layouts.app')
@section('title', 'Pulsa & Tagihan')
@section('page_title', 'Pulsa & Tagihan')

@php
    $pill = 'display:inline-block;padding:0.45rem 0.9rem;border-radius:999px;font-size:0.82rem;text-decoration:none;margin:0 0.4rem 0.5rem 0;border:1px solid rgba(127,127,127,0.3);color:inherit;';
    $pillOn = 'background:var(--gold);color:#111;border-color:var(--gold);font-weight:700;';
@endphp

@section('content')
    @if ($unavailable)
        <div class="alert alert-info" style="margin-bottom:1.2rem;"><i class="fas fa-info-circle"></i> <span>{{ $unavailable }}</span></div>
    @endif

    <div style="display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:1.5rem;align-items:start;">
        <div class="dash-card">
            @if ($catalog === [])
                <div style="text-align:center;padding:3rem 1rem;color:var(--text-muted);">
                    <i class="fas fa-mobile-alt" style="font-size:2rem;display:block;margin-bottom:0.6rem;"></i>
                    Produk belum tersedia.
                </div>
            @else
                <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:0.6rem;">Kategori</div>
                <div style="margin-bottom:1rem;">
                    @foreach ($catalog as $c)
                        <a href="{{ route('user.pay.index', ['category' => $c['category']]) }}" style="{{ $pill }}{{ $c['category'] === $category ? $pillOn : '' }}">{{ $c['category'] }}</a>
                    @endforeach
                </div>

                @if ($brands !== [])
                    <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:0.6rem;">Provider</div>
                    <div style="margin-bottom:1.2rem;">
                        @foreach ($brands as $b)
                            <a href="{{ route('user.pay.index', ['category' => $category, 'brand' => $b['brand']]) }}" style="{{ $pill }}{{ $b['brand'] === $provider ? $pillOn : '' }}">
                                {{ $b['brand'] }} <small style="opacity:0.7;">mulai {{ \App\Support\Money::format($b['min_price']) }}</small>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($provider !== '' && $products->isNotEmpty())
                    <form method="POST" action="{{ route('user.pay.store') }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Nomor tujuan <span style="color:#EF4444;">*</span></label>
                            <input type="text" name="customer_no" class="form-control" required maxlength="40" inputmode="numeric"
                                value="{{ old('customer_no') }}"
                                placeholder="{{ $category === 'PLN' ? 'Nomor meter / ID pelanggan' : ($category === 'Games' ? 'ID game (gabung ID server bila ada)' : 'Contoh: 081234567890') }}">
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:0.7rem;margin-bottom:1.2rem;">
                            @foreach ($products as $p)
                                <label style="display:block;padding:0.8rem;border:1px solid rgba(127,127,127,0.3);border-radius:12px;cursor:pointer;">
                                    <input type="radio" name="sku" value="{{ $p->buyer_sku_code }}" {{ old('sku') === $p->buyer_sku_code ? 'checked' : '' }} required>
                                    <strong style="display:block;font-size:0.88rem;margin-top:0.3rem;">{{ $p->product_name }}</strong>
                                    <span style="font-weight:800;color:var(--gold);">@rupiah($p->sell_price)</span>
                                    @if ($p->desc && $p->desc !== '-')
                                        <small style="display:block;color:var(--text-muted);margin-top:0.2rem;">{{ \Illuminate\Support\Str::limit($p->desc, 80) }}</small>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="btn-primary" {{ $unavailable ? 'disabled' : '' }}><i class="fas fa-qrcode"></i> Bayar dengan QRIS</button>
                        <div style="font-size:0.78rem;color:var(--text-muted);margin-top:0.6rem;">Pastikan nomor benar. Transaksi diproses otomatis setelah pembayaran diterima.</div>
                    </form>
                @elseif ($brands !== [])
                    <div style="color:var(--text-muted);font-size:0.88rem;">Pilih provider untuk melihat produk.</div>
                @endif
            @endif
        </div>

        <div class="dash-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.8rem;">
                <strong>Transaksi terakhir</strong>
                <a href="{{ route('user.pay.transactions') }}" style="font-size:0.8rem;">Semua</a>
            </div>
            @forelse ($recent as $tx)
                <a href="{{ route('user.pay.show', $tx) }}" style="display:block;padding:0.6rem 0;border-bottom:1px solid rgba(127,127,127,0.18);color:inherit;text-decoration:none;">
                    <strong style="display:block;font-size:0.85rem;">{{ $tx->product_name }}</strong>
                    <small style="color:var(--text-muted);">{{ $tx->customer_no }} &middot; @wib($tx->created_at, 'd M H:i')</small>
                    <div style="margin-top:0.3rem;">@include('user.pay._badge', ['tx' => $tx])</div>
                </a>
            @empty
                <div style="color:var(--text-muted);font-size:0.85rem;">Belum ada transaksi.</div>
            @endforelse
        </div>
    </div>
@endsection