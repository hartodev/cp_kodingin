@php
    $menuBrand = \App\Support\Rinova::brand('name', 'RINOVA');
    $menuLogo = \App\Support\Rinova::brand('logo');
    $menuGroups = \App\Support\AdminMenu::for(auth()->user());
@endphp
<aside class="sidebar" id="sidebar">

    {{-- Logo --}}
    <div class="logo-section">
        <a href="{{ route('admin.dashboard') }}" class="logo" title="{{ $menuBrand }}">
            @if ($menuLogo)
                <img src="{{ asset('storage/' . $menuLogo) }}" alt="{{ $menuBrand }}" class="rv-logo-img">
            @else
                <div class="logo-icon">{{ strtoupper(mb_substr($menuBrand, 0, 1)) }}</div>
            @endif
            <span class="logo-text">{{ $menuBrand }}</span>
        </a>
    </div>

    {{-- Cari menu --}}
    <div class="rv-menu-search">
        <i class="fas fa-search"></i>
        <input type="text" id="rvMenuSearch" placeholder="Cari menu..." autocomplete="off">
    </div>

    <nav id="rvMenu">
        @foreach ($menuGroups as $group)
            <div class="menu-group">
                <div class="menu-title">{{ $group['title'] }}</div>
                @foreach ($group['items'] as $item)
                    <a href="{{ $item['url'] }}" class="menu-item {{ $item['is_active'] ? 'active' : '' }}" title="{{ $item['label'] }}">
                        <i class="{{ $item['icon'] }} menu-icon"></i>
                        <span>{{ $item['label'] }}</span>
                        @if ($item['count'] > 0)
                            <em class="rv-badge">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</em>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach

        <div class="menu-group">
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="menu-item rv-menu-button">
                    <i class="fas fa-sign-out-alt menu-icon"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </nav>

</aside>