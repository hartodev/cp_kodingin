@extends('frontend.layouts.app')

@section('title', $line['name'] ?? 'Rinova Digital')
@section('meta_description', 'Template, source code, e-book, dan aset desain siap pakai. Bayar QRIS, langsung unduh.')

@section('content')
    <section style="padding:5rem 3rem 6rem;position:relative;z-index:2;">
        <div style="max-width:1200px;margin:0 auto;">
            <div class="reveal" style="text-align:center;margin-bottom:2.5rem;">
                <span class="section-eyebrow">{{ $line['name'] ?? 'Rinova Digital' }}</span>
                <h1 class="section-title">Produk digital siap pakai</h1>
                <p class="section-sub" style="margin:0 auto;">{{ $line['tagline'] ?? 'Template, source code, dan e-book.' }}</p>
            </div>

            <form method="GET" action="{{ route('digital.index') }}" style="display:flex;gap:0.6rem;flex-wrap:wrap;justify-content:center;margin-bottom:2rem;">
                <a href="{{ route('digital.index', array_filter(['q' => $q])) }}" class="{{ $category === '' ? 'btn-gold' : 'btn-outline' }}" style="padding:0.5rem 1rem;">Semua</a>
                @foreach ($categories as $k => $v)
                    <a href="{{ route('digital.index', array_filter(['category' => $k, 'q' => $q])) }}" class="{{ $category === $k ? 'btn-gold' : 'btn-outline' }}" style="padding:0.5rem 1rem;">{{ $v }}</a>
                @endforeach
                <input type="hidden" name="category" value="{{ $category }}">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari produk..." style="max-width:220px;">
            </form>

            @if ($products->isEmpty())
                <div style="text-align:center;color:var(--text-secondary);padding:3rem;">Belum ada produk.</div>
            @else
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.5rem;">
                    @foreach ($products as $p)
                        <a href="{{ route('digital.show', $p) }}" class="course-card reveal">
                            <div class="course-card-img">
                                @if ($p->coverUrl())
                                    <img src="{{ $p->coverUrl() }}" alt="{{ $p->title }}" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
                                @else
                                    <i class="fas fa-box-open" style="color:var(--gold-primary);font-size:2.5rem;"></i>
                                @endif
                            </div>
                            <div class="course-card-body">
                                <span class="course-card-category">{{ $p->categoryLabel() }}</span>
                                <div class="course-card-title">{{ $p->title }}</div>
                                @if ($p->summary) <div style="font-size:0.82rem;color:var(--text-secondary);">{{ \Illuminate\Support\Str::limit($p->summary, 90) }}</div> @endif
                            </div>
                            <div class="course-card-footer">
                                <span style="font-size:0.82rem;color:var(--text-secondary);"><i class="fas fa-download"></i> {{ $p->sales_count }}</span>
                                <span style="font-weight:800;color:var(--gold-primary);">{{ $p->priceLabel() }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
                <div style="margin-top:2rem;">{{ $products->links('pagination::simple-default') }}</div>
            @endif
        </div>
    </section>
@endsection