@extends('frontend.layouts.app')

@section('title', $product->title)
@section('meta_description', $product->summary ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 155))

@section('content')
    <section style="padding:5rem 1.5rem 6rem;position:relative;z-index:2;">
        <div style="max-width:1100px;margin:0 auto;display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:2.5rem;align-items:start;">
            <div>
                <div style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:1rem;">
                    <a href="{{ route('market.index') }}" style="color:var(--gold-primary);text-decoration:none;">{{ $line['name'] ?? 'Market' }}</a>
                    <span style="margin:0 0.4rem;">/</span>{{ $product->categoryLabel() }}
                </div>
                <h1 style="font-size:clamp(1.6rem,3.5vw,2.4rem);font-weight:900;margin-bottom:0.6rem;">{{ $product->title }}</h1>
                <div style="color:var(--text-secondary);margin-bottom:1.2rem;"><i class="fas fa-store"></i> {{ $product->seller->store_name }}</div>
                @if ($product->summary) <p style="color:var(--text-secondary);font-size:1rem;margin-bottom:1.5rem;">{{ $product->summary }}</p> @endif
                @if ($product->coverUrl())
                    <img src="{{ $product->coverUrl() }}" alt="{{ $product->title }}" style="width:100%;border-radius:18px;margin-bottom:1.5rem;">
                @endif
                @if ($product->description)
                    <div style="white-space:pre-line;color:var(--text-secondary);line-height:1.8;">{{ $product->description }}</div>
                @endif
            </div>

            <div style="position:sticky;top:90px;padding:1.8rem;background:rgba(255,255,255,0.04);border:1px solid color-mix(in srgb, var(--gold-primary) 20%, transparent);border-radius:20px;">
                @if (session('error'))
                    <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
                @endif
                <div style="font-size:2rem;font-weight:900;color:var(--gold-primary);margin-bottom:1rem;">{{ $product->priceLabel() }}</div>
                @auth
                    @if ($owned)
                        <a href="{{ route('user.market.download', $owned) }}" class="btn-gold" style="width:100%;text-align:center;display:block;"><i class="fas fa-download"></i> Unduh</a>
                        <div style="font-size:0.8rem;color:var(--text-secondary);margin-top:0.6rem;">Kamu sudah memiliki aplikasi ini.</div>
                    @else
                        <form method="POST" action="{{ route('user.market.buy', $product) }}">
                            @csrf
                            <button type="submit" class="btn-gold" style="width:100%;"><i class="fas fa-qrcode"></i> Beli dengan QRIS</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('auth.login') }}" class="btn-gold" style="width:100%;text-align:center;display:block;margin-bottom:0.6rem;">Masuk untuk membeli</a>
                    <a href="{{ route('auth.register') }}" class="btn-outline" style="width:100%;text-align:center;display:block;">Daftar</a>
                @endauth
                @if ($product->demo_url)
                    <a href="{{ $product->demo_url }}" target="_blank" rel="noopener nofollow" class="btn-outline" style="width:100%;text-align:center;display:block;margin-top:0.6rem;"><i class="fas fa-eye"></i> Lihat demo</a>
                @endif
                <div style="margin-top:1.5rem;padding-top:1.2rem;border-top:1px solid rgba(255,255,255,0.08);font-size:0.85rem;color:var(--text-secondary);display:flex;flex-direction:column;gap:0.5rem;">
                    <span><i class="fas fa-tag" style="width:18px;"></i> {{ $product->categoryLabel() }}</span>
                    @if ($product->version) <span><i class="fas fa-code-branch" style="width:18px;"></i> Versi {{ $product->version }}</span> @endif
                    <span><i class="fas fa-file-archive" style="width:18px;"></i> {{ $product->sizeLabel() }}</span>
                    <span><i class="fas fa-shopping-bag" style="width:18px;"></i> Terjual {{ $product->sales_count }}</span>
                    <span><i class="fas fa-shield-alt" style="width:18px;"></i> Diperiksa admin sebelum tayang</span>
                </div>
            </div>
        </div>
    </section>
@endsection