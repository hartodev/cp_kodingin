@php
    // Halaman modul Dynamic Platform memakai panel terang di dalam tema admin.
    $dp = request()->routeIs('admin.applications.*', 'admin.components.*');

    // Header membaca section 'page_title'. Jika view tidak mengisinya, pakai 'title'.
    if (! $__env->hasSection('page_title')) {
        $__env->inject('page_title', trim($__env->yieldContent('title', 'Dashboard')));
    }

    $brandName = \App\Support\Rinova::brand('name', 'RINOVA');
    $brandFavicon = \App\Support\Rinova::brand('favicon');
    $brandPrimary = \App\Support\Rinova::brand('primary_color');
    $brandSecondary = \App\Support\Rinova::brand('secondary_color');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') - {{ $brandName }} Admin</title>
    @if ($brandFavicon)
        <link rel="icon" href="{{ asset('storage/' . $brandFavicon) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="{{ asset('backend/assets/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/assets/css/rinova-admin.css') }}?v=w15">

    @if ($brandPrimary || $brandSecondary)
        <style>
            :root {
                @if ($brandPrimary) --gold-pure: {{ $brandPrimary }}; --rv-primary: {{ $brandPrimary }}; @endif
                @if ($brandSecondary) --gold-glow: {{ $brandSecondary }}; @endif
            }
        </style>
    @endif

    @if ($dp)
        <link rel="stylesheet" href="{{ asset('backend/assets/css/dynamic-platform.css') }}">
    @endif

    @yield('styles')
    @stack('styles')
</head>
<body class="rv-admin">
    <div class="app-container">

        @include('admin.layouts.sidebar')
        <div class="rv-overlay" id="rvOverlay"></div>

        <div class="main-wrapper" id="mainWrapper">

            @include('admin.layouts.header')

            <div class="main-content">

                @if ($dp)
                    {{-- Halaman Dynamic Platform menampilkan pesan error, info, dan validasi sendiri. --}}
                    @if (session('success'))
                        <div class="alert alert-success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
                    @endif
                    @if (session('warning'))
                        <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> {{ session('warning') }}</div>
                    @endif

                    <div class="dp-scope">
                        @yield('content')
                    </div>
                @else
                    @include('admin.layouts.alert')

                    @yield('content')
                @endif

            </div>

            @include('admin.layouts.footer')

        </div>
    </div>

    <script src="{{ asset('backend/assets/js/admin.js') }}?v=w15"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>