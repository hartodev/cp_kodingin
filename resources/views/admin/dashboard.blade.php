@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@php
    $hour = (int) \App\Support\Rinova::localTime(now())->format('H');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    $trend = $stats['orders_trend'];
    $orderStatus = [
        'pending' => ['Menunggu', 'pending'],
        'waiting_verification' => ['Cek verifikasi', 'waiting'],
        'verified' => ['Terverifikasi', 'verified'],
        'failed' => ['Gagal', 'inactive'],
        'cancelled' => ['Dibatalkan', 'inactive'],
    ];
@endphp

@section('content')

{{-- Sapaan --}}
<div class="rv-hello">
    <div>
        <h2>{{ $greet }}, {{ \Illuminate\Support\Str::of($me->name)->before(' ') }}</h2>
        <p>@wib(now(), 'l, d F Y') &middot; ringkasan {{ $monthLabel }}</p>
    </div>
    <a href="{{ route('admin.dashboard', ['refresh' => 1]) }}" class="btn-secondary rv-btn-sm" title="Hitung ulang angka">
        <i class="fas fa-sync-alt"></i> Perbarui
    </a>
</div>

{{-- Kartu angka --}}
<div class="rv-kpis">
    @can('pengguna.lihat')
    <a class="rv-kpi" href="{{ route('admin.users.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-users"></i></span>
        <span class="rv-kpi-label">Member</span>
        <strong class="rv-kpi-value">{{ number_format($stats['members'], 0, ',', '.') }}</strong>
        <small>+{{ number_format($stats['members_new'], 0, ',', '.') }} bulan ini</small>
    </a>
    @endcan

    @can('academy.kelola')
    <a class="rv-kpi" href="{{ route('admin.courses.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-book"></i></span>
        <span class="rv-kpi-label">Kursus aktif</span>
        <strong class="rv-kpi-value">{{ $stats['courses_active'] }}</strong>
        <small>dari {{ $stats['courses'] }} kursus</small>
    </a>
    <a class="rv-kpi" href="{{ route('admin.enrollments.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-graduation-cap"></i></span>
        <span class="rv-kpi-label">Enrollment aktif</span>
        <strong class="rv-kpi-value">{{ number_format($stats['enrollments'], 0, ',', '.') }}</strong>
        <small>+{{ $stats['enrollments_new'] }} bulan ini</small>
    </a>
    @endcan

    @can('academy.order')
    <a class="rv-kpi" href="{{ route('admin.orders.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-shopping-cart"></i></span>
        <span class="rv-kpi-label">Order bulan ini</span>
        <strong class="rv-kpi-value">{{ $stats['orders_month'] }}</strong>
        <small>
            @if ($trend === null)
                <span class="rv-up">baru</span> (bulan lalu 0)
            @elseif ($trend > 0)
                <span class="rv-up"><i class="fas fa-arrow-up"></i> {{ $trend }}%</span> vs bulan lalu
            @elseif ($trend < 0)
                <span class="rv-down"><i class="fas fa-arrow-down"></i> {{ abs($trend) }}%</span> vs bulan lalu
            @else
                sama dengan bulan lalu
            @endif
        </small>
    </a>
    @endcan

    @can('academy.verifikasi')
    <a class="rv-kpi {{ $stats['pending_verif'] ? 'is-alert' : '' }}" href="{{ route('admin.verifications.index') }}">
        <span class="rv-kpi-icon"><i class="fab fa-youtube"></i></span>
        <span class="rv-kpi-label">Menunggu verifikasi</span>
        <strong class="rv-kpi-value">{{ $stats['pending_verif'] }}</strong>
        <small>{{ $stats['pending_verif'] ? 'perlu dicek' : 'semua beres' }}</small>
    </a>
    @endcan

    @can('pesan.kelola')
    <a class="rv-kpi {{ $stats['unread_contacts'] ? 'is-warn' : '' }}" href="{{ route('admin.contacts.index') }}">
        <span class="rv-kpi-icon"><i class="fas fa-envelope"></i></span>
        <span class="rv-kpi-label">Pesan belum dibaca</span>
        <strong class="rv-kpi-value">{{ $stats['unread_contacts'] }}</strong>
        <small>{{ $stats['unread_contacts'] ? 'perlu dibalas' : 'kotak masuk bersih' }}</small>
    </a>
    @endcan
</div>

{{-- Ekosistem RINOVA (W9.1): 30 hari terakhir --}}
@php
    $rp = fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
    $ecoCards = [];
    $byLine = $eco['payments']['by_line'] ?? [];
    if ($me->can('keuangan.lihat') && ! empty($eco['payments'])) {
        $ecoCards[] = ['QRIS masuk', 'fas fa-qrcode', 'admin.payments.index', $rp($eco['payments']['total']), $eco['payments']['count'] . ' pembayaran, ' . $eco['payments']['pending'] . ' menunggu', false];
    }
    if ($me->can('academy.order') && ! empty($eco['academy'])) {
        $ecoCards[] = ['Academy', 'fas fa-graduation-cap', 'admin.orders.index', $eco['academy']['orders'] . ' order', $eco['academy']['verified'] . ' terverifikasi, QRIS ' . $rp($byLine['academy'] ?? 0), false];
    }
    if ($me->can('pay.kelola') && ! empty($eco['pay'])) {
        $ecoCards[] = ['Pay (PPOB)', 'fas fa-bolt', 'admin.ppob.transactions.index', $eco['pay']['success'] . ' sukses', 'omzet ' . $rp($eco['pay']['omzet']) . ', margin ' . $rp($eco['pay']['margin']), ($eco['pay']['refund_needed'] ?? 0) > 0];
    }
    if ($me->can('tech.kelola') && ! empty($eco['tech'])) {
        $ecoCards[] = ['Tech', 'fas fa-laptop-code', 'admin.tech.projects.index', $eco['tech']['active'] . ' proyek jalan', $eco['tech']['new_leads'] . ' lead baru, lunas ' . $rp($eco['tech']['paid']) . ', piutang ' . $rp($eco['tech']['unpaid']), ($eco['tech']['new_leads'] ?? 0) > 0];
    }
    if ($me->can('digital.kelola') && ! empty($eco['digital'])) {
        $ecoCards[] = ['Digital', 'fas fa-file-download', 'admin.digital.orders.index', $eco['digital']['orders'] . ' terjual', 'pendapatan ' . $rp($eco['digital']['revenue']), false];
    }
    if ($me->can('market.kelola') && ! empty($eco['market'])) {
        $ecoCards[] = ['Market', 'fas fa-store', 'admin.market.orders.index', $rp($eco['market']['gmv']), 'komisi ' . $rp($eco['market']['commission']) . ', ' . $eco['market']['sellers'] . ' seller, ' . $eco['market']['review'] . ' menunggu review', ($eco['market']['review'] ?? 0) > 0];
    }
@endphp

@if ($health && ($health['fail'] > 0 || $health['warn'] > 0))
<a class="rv-health-bar {{ $health['fail'] > 0 ? 'is-fail' : 'is-warn' }}" href="{{ route('admin.system.health') }}">
    <i class="fas fa-heartbeat"></i>
    <span>Kesehatan sistem: <strong>{{ $health['fail'] }} gagal</strong>, {{ $health['warn'] }} perlu perhatian. Lihat detail</span>
</a>
@endif

@if (count($ecoCards))
<h3 class="rv-subhead">Ekosistem RINOVA <small>30 hari terakhir</small></h3>
<div class="rv-kpis">
    @foreach ($ecoCards as [$label, $icon, $route, $value, $note, $warn])
    <a class="rv-kpi {{ $warn ? 'is-warn' : '' }}" href="{{ route($route) }}">
        <span class="rv-kpi-icon"><i class="{{ $icon }}"></i></span>
        <span class="rv-kpi-label">{{ $label }}</span>
        <strong class="rv-kpi-value rv-kpi-value-sm">{{ $value }}</strong>
        <small>{{ $note }}</small>
    </a>
    @endforeach
</div>
@endif

<div class="rv-grid rv-grid-main">

    {{-- Grafik 30 hari --}}
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-chart-bar"></i></div>
                30 hari terakhir
            </div>
            <div class="rv-legend">
                <span><i class="rv-dot rv-dot-a"></i> Order ({{ $chart['total_orders'] }})</span>
                <span><i class="rv-dot rv-dot-b"></i> Member baru ({{ $chart['total_users'] }})</span>
            </div>
        </div>
        <div class="rv-chart" role="img" aria-label="Grafik order dan member baru per hari">
            @foreach ($chart['rows'] as $row)
                <div class="rv-chart-col" title="{{ $row['label'] }}: {{ $row['orders'] }} order, {{ $row['users'] }} member baru">
                    <div class="rv-chart-bars">
                        <span class="rv-bar rv-bar-a" style="height: {{ round($row['orders'] / $chart['max'] * 100) }}%"></span>
                        <span class="rv-bar rv-bar-b" style="height: {{ round($row['users'] / $chart['max'] * 100) }}%"></span>
                    </div>
                    <span class="rv-chart-x">{{ $loop->index % 5 === 0 || $loop->last ? $row['label'] : '' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Perlu ditindaklanjuti --}}
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-tasks"></i></div>
                Perlu ditindaklanjuti
            </div>
        </div>
        <div class="rv-list">
            @foreach ($pendingVerifications as $verif)
                <a class="rv-row" href="{{ route('admin.verifications.show', $verif) }}">
                    <span class="rv-avatar">{{ strtoupper(mb_substr($verif->user->name ?? '?', 0, 2)) }}</span>
                    <span class="rv-row-main">
                        <strong>{{ $verif->user->name ?? '-' }}</strong>
                        <small><i class="fab fa-youtube"></i> verifikasi &middot; {{ $verif->created_at?->diffForHumans() }}</small>
                    </span>
                    <span class="status pending">Cek</span>
                </a>
            @endforeach
            @foreach ($unreadContacts as $contact)
                <a class="rv-row" href="{{ route('admin.contacts.show', $contact) }}">
                    <span class="rv-avatar rv-avatar-alt"><i class="fas fa-envelope"></i></span>
                    <span class="rv-row-main">
                        <strong>{{ $contact->subject ?: $contact->name }}</strong>
                        <small>{{ $contact->name }} &middot; {{ $contact->created_at?->diffForHumans() }}</small>
                    </span>
                    <span class="status waiting">Baca</span>
                </a>
            @endforeach
            @if ($pendingVerifications->isEmpty() && $unreadContacts->isEmpty())
                <div class="empty-state rv-empty">
                    <i class="fas fa-check-circle"></i>
                    <p>Tidak ada yang menunggu. Mantap.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="rv-grid">

    @can('academy.order')
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-shopping-cart"></i></div>
                Order terbaru
            </div>
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary rv-btn-sm">Semua</a>
        </div>
        <div class="rv-list">
            @forelse ($latestOrders as $order)
                @php [$stLabel, $stClass] = $orderStatus[$order->status] ?? [ucfirst($order->status), 'pending']; @endphp
                <a class="rv-row" href="{{ route('admin.orders.show', $order) }}">
                    <span class="rv-row-main">
                        <strong class="rv-mono">{{ $order->invoice_id }}</strong>
                        <small>{{ $order->user->name ?? '-' }} &middot; {{ $order->items_count }} kursus &middot; @wib($order->created_at, 'd M H:i')</small>
                    </span>
                    <span class="status {{ $stClass }}">{{ $stLabel }}</span>
                </a>
            @empty
                <div class="empty-state rv-empty"><i class="fas fa-inbox"></i><p>Belum ada order.</p></div>
            @endforelse
        </div>
    </div>
    @endcan

    @can('pengguna.lihat')
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-user-plus"></i></div>
                Member terbaru
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary rv-btn-sm">Semua</a>
        </div>
        <div class="rv-list">
            @forelse ($latestUsers as $user)
                <a class="rv-row" href="{{ route('admin.users.show', $user) }}">
                    <span class="rv-avatar">{{ strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                    <span class="rv-row-main">
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $user->email }}</small>
                    </span>
                    <small class="rv-muted">{{ $user->created_at?->diffForHumans() }}</small>
                </a>
            @empty
                <div class="empty-state rv-empty"><i class="fas fa-users"></i><p>Belum ada member.</p></div>
            @endforelse
        </div>
    </div>
    @endcan

    @can('academy.kelola')
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-fire"></i></div>
                Kursus terpopuler
            </div>
            <a href="{{ route('admin.courses.index') }}" class="btn-secondary rv-btn-sm">Semua</a>
        </div>
        <div class="rv-list">
            @forelse ($popularCourses as $course)
                <a class="rv-row" href="{{ route('admin.courses.show', $course) }}">
                    <span class="rv-rank">{{ $loop->iteration }}</span>
                    <span class="rv-row-main">
                        <strong class="rv-ellipsis">{{ $course->title }}</strong>
                        <small>{{ $course->enrollments_count }} siswa</small>
                    </span>
                    <span class="status {{ $course->status }}">{{ ucfirst($course->status) }}</span>
                </a>
            @empty
                <div class="empty-state rv-empty"><i class="fas fa-book"></i><p>Belum ada kursus.</p></div>
            @endforelse
        </div>
    </div>
    @endcan

    {{-- Lini RINOVA --}}
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-th-large"></i></div>
                Lini RINOVA
            </div>
        </div>
        <div class="rv-list">
            @foreach ($lines as $line)
                <div class="rv-row">
                    <span class="rv-avatar rv-avatar-alt"><i class="fas {{ $line['icon'] }}"></i></span>
                    <span class="rv-row-main">
                        <strong>{{ $line['name'] }}</strong>
                        <small>{{ $line['tagline'] }}</small>
                    </span>
                    <span class="status {{ $line['enabled'] ? 'verified' : 'draft' }}">{{ $line['enabled'] ? 'Aktif' : 'Segera' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @can('auditlog.lihat')
    <div class="data-section rv-panel">
        <div class="section-header">
            <div class="section-title">
                <div class="section-icon"><i class="fas fa-history"></i></div>
                Aktivitas admin
            </div>
        </div>
        <div class="rv-list">
            @forelse ($activities as $log)
                <div class="rv-row">
                    <span class="rv-dot-status {{ ($log->status ?? 200) >= 400 ? 'is-bad' : 'is-ok' }}"></span>
                    <span class="rv-row-main">
                        <strong class="rv-ellipsis">{{ $log->description ?: $log->action }}</strong>
                        <small>{{ $log->user->name ?? 'Sistem' }} &middot; @wib($log->created_at, 'd M H:i')</small>
                    </span>
                </div>
            @empty
                <div class="empty-state rv-empty"><i class="fas fa-history"></i><p>Belum ada aktivitas tercatat.</p></div>
            @endforelse
        </div>
    </div>
    @endcan
</div>

<style>
.rv-subhead { font-size: 1rem; font-weight: 700; margin: 0.5rem 0 0.75rem; }
.rv-subhead small { font-weight: 400; color: var(--text-muted); font-size: 0.8rem; margin-left: 0.4rem; }
.rv-kpi-value-sm { font-size: 1.25rem; }
.rv-health-bar { display: flex; gap: 0.6rem; align-items: center; padding: 0.7rem 1rem; border-radius: 10px; margin-bottom: 1rem; text-decoration: none; }
.rv-health-bar.is-warn { background: rgba(245, 158, 11, 0.12); color: #B45309; }
.rv-health-bar.is-fail { background: rgba(239, 68, 68, 0.12); color: #B91C1C; }
</style>

<p class="rv-footnote">Angka diperbarui otomatis setiap 2 menit. Terakhir dihitung @wib($generatedAt, 'H:i') WIB.</p>

@endsection