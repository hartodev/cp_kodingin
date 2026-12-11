@php
    // Halaman modul Dynamic Platform memakai panel terang di dalam tema admin.
    $dp = request()->routeIs('admin.applications.*', 'admin.components.*');

    // Header membaca section 'page_title'. Jika view tidak mengisinya, pakai 'title'.
    if (! $__env->hasSection('page_title')) {
        $__env->inject('page_title', trim($__env->yieldContent('title', 'Dashboard')));
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - KodinginYuk Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="{{ asset('backend/assets/css/admin.css') }}">

    @if ($dp)
        <link rel="stylesheet" href="{{ asset('backend/assets/css/dynamic-platform.css') }}">
    @endif

    @yield('styles')
    @stack('styles')
</head>
<body>
    <div class="app-container">

        @include('admin.layouts.sidebar')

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

    <script src="{{ asset('backend/assets/js/admin.js') }}"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
