@php
    $me = auth()->user();
    $myRole = $me->getRoleNames()->first();
    $myRoleLabel = $myRole ? \App\Support\RinovaRoles::label($myRole) : 'Admin';
    $badges = \App\Support\AdminBadges::all();
    $notifTotal = array_sum($badges);
@endphp
<header class="main-header">

    {{-- Kiri: toggle + judul halaman --}}
    <div class="rv-header-left">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" title="Buka/tutup menu">
            <i class="fas fa-bars"></i>
        </button>
        <div class="header-left">
            <h1>@yield('page_title', 'Dashboard')</h1>
        </div>
    </div>

    {{-- Kanan: lihat situs, notifikasi, profil --}}
    <div class="header-right">

        <a href="{{ route('home') }}" class="rv-icon-btn" target="_blank" rel="noopener" title="Lihat website">
            <i class="fas fa-external-link-alt"></i>
        </a>

        {{-- Notifikasi --}}
        <div class="rv-dropdown">
            <button class="notif-btn" type="button" data-rv-toggle="rvNotif" title="Notifikasi">
                <i class="fas fa-bell"></i>
                @if ($notifTotal > 0)
                    <span class="notif-badge">{{ $notifTotal > 9 ? '9+' : $notifTotal }}</span>
                @endif
            </button>
            <div class="rv-dropdown-menu" id="rvNotif">
                <div class="rv-dropdown-head">Perlu ditindaklanjuti</div>
                @if (Route::has('admin.verifications.index') && $me->can('academy.verifikasi'))
                    <a href="{{ route('admin.verifications.index', ['status' => 'pending']) }}">
                        <i class="fab fa-youtube"></i> Verifikasi YouTube
                        <em class="rv-badge {{ $badges['verifications'] ? '' : 'is-zero' }}">{{ $badges['verifications'] }}</em>
                    </a>
                @endif
                @if (Route::has('admin.contacts.index') && $me->can('pesan.kelola'))
                    <a href="{{ route('admin.contacts.index') }}">
                        <i class="fas fa-envelope"></i> Pesan belum dibaca
                        <em class="rv-badge {{ $badges['contacts'] ? '' : 'is-zero' }}">{{ $badges['contacts'] }}</em>
                    </a>
                @endif
            </div>
        </div>

        {{-- Profil --}}
        <div class="rv-dropdown">
            <button class="user-profile" type="button" data-rv-toggle="rvProfile">
                <div class="user-avatar">
                    @if ($me->image && $me->image !== '/default-files/avatar.png')
                        <img src="{{ asset($me->image) }}" alt="{{ $me->name }}">
                    @else
                        {{ strtoupper(mb_substr($me->name, 0, 2)) }}
                    @endif
                </div>
                <span class="rv-user-text">
                    <strong>{{ $me->name }}</strong>
                    <small>{{ $myRoleLabel }}</small>
                </span>
                <i class="fas fa-chevron-down rv-caret"></i>
            </button>
            <div class="rv-dropdown-menu" id="rvProfile">
                <div class="rv-dropdown-head">
                    {{ $me->email }}
                </div>
                @if (Route::has('admin.users.edit') && $me->can('pengguna.kelola'))
                    <a href="{{ route('admin.users.edit', $me) }}"><i class="fas fa-user-cog"></i> Profil saya</a>
                @endif
                <a href="{{ route('home') }}" target="_blank" rel="noopener"><i class="fas fa-globe"></i> Lihat website</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit"><i class="fas fa-sign-out-alt"></i> Keluar</button>
                </form>
            </div>
        </div>

    </div>
</header>