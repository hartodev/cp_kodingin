{{--
    Brand RINOVA di <head> (W2.1): favicon dan warna dari Pengaturan.
    Dimuat SETELAH CSS halaman, jadi variabel di sini menimpa warna bawaan.
    Nama variabel lama di tiap area tetap didukung:
      website  : --gold-primary, --gold-light
      member   : --gold, --gold-light
      admin    : --gold-pure, --gold-glow
--}}
@if ($brand['favicon_url'])
    <link rel="icon" href="{{ $brand['favicon_url'] }}">
    <link rel="apple-touch-icon" href="{{ $brand['favicon_url'] }}">
@endif
<meta name="theme-color" content="{{ $brand['colors']['primary'] }}">
<style>
    :root {
        --rv-primary: {{ $brand['colors']['primary'] }};
        --rv-secondary: {{ $brand['colors']['secondary'] }};
        @if ($brand['colors']['custom'])
            --gold-primary: {{ $brand['colors']['primary'] }};
            --gold: {{ $brand['colors']['primary'] }};
            --gold-pure: {{ $brand['colors']['primary'] }};
            --gold-light: {{ $brand['colors']['secondary'] }};
            --gold-glow: {{ $brand['colors']['secondary'] }};
        @endif
    }
    .rv-brand-logo { height: 36px; max-width: 180px; object-fit: contain; vertical-align: middle; }
    .auth-logo .rv-brand-logo { height: 56px; max-width: 240px; }
    .sidebar-logo .rv-brand-logo { height: 34px; max-width: 170px; }
    .footer-logo .rv-brand-logo { height: 42px; }
</style>