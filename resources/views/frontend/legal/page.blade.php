@extends('frontend.layouts.app')

@section('title', $pageTitle)
@section('meta_description', $pageTitle . ' ' . $brand['name'])

@section('content')
<section class="rv-section rv-legal-wrap">
    <div class="rv-container rv-legal-grid">
        <aside class="rv-legal-nav">
            <a href="{{ route('legal.terms') }}" class="{{ $pageKey === 'terms' ? 'active' : '' }}"><i class="fas fa-file-contract"></i> Syarat &amp; Ketentuan</a>
            <a href="{{ route('legal.privacy') }}" class="{{ $pageKey === 'privacy' ? 'active' : '' }}"><i class="fas fa-user-shield"></i> Kebijakan Privasi</a>
            <a href="{{ route('legal.delete-account') }}" class="{{ $pageKey === 'delete-account' ? 'active' : '' }}"><i class="fas fa-user-slash"></i> Hapus Akun</a>
        </aside>

        <article class="rv-legal">
            <span class="section-eyebrow">{{ $brand['name'] }}</span>
            <h1>{{ $pageTitle }}</h1>
            <p class="rv-legal-date">Berlaku sejak {{ $updatedAt }}</p>

            @if ($customHtml)
                {!! $customHtml !!}
            @else
                @include('frontend.legal._' . $pageKey)
            @endif

            <div class="rv-legal-contact">
                <strong>Ada pertanyaan?</strong>
                Hubungi kami
                @if ($contactEmail) lewat email <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>@endif
                @if ($whatsapp) atau <a href="{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                @if (! $contactEmail && ! $whatsapp) lewat <a href="{{ url('/contact') }}">halaman kontak</a>@endif.
            </div>
        </article>
    </div>
</section>
@endsection