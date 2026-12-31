{{-- Logo brand: gambar dari Pengaturan, atau nama kalau belum ada logo (W2.1). --}}
<a href="{{ url('/') }}" class="{{ $class ?? '' }}" title="{{ $brand['name'] }}">
    @if ($brand['logo_url'])
        <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" class="rv-brand-logo">
    @else
        {{ $brand['name'] }}
    @endif
</a>