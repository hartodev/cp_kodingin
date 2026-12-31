@extends('frontend.layouts.app')

@section('title', $brand['name'])
@section('title_suffix', $brand['tagline'] ?: 'Ekosistem Digital')
@section('meta_description', $brand['description'] ?: 'Belajar, bertransaksi, dan membangun aplikasi dalam satu ekosistem.')

@php
    // Isi tambahan per lini (W3.1). Nama dan tagline tetap dari Pengaturan > Lini RINOVA.
    $lineInfo = [
        'academy' => ['cta' => 'Lihat kursus', 'url' => url('/courses'), 'points' => ['Kursus pemrograman dan desain', 'Akses lewat subscribe YouTube atau QRIS', 'Sertifikat kelulusan']],
        'pay' => ['cta' => 'Beli sekarang', 'url' => url('/pay'), 'points' => ['Pulsa, paket data, token listrik', 'Bayar tagihan PLN, BPJS, PDAM', 'Pembayaran QRIS']],
        'tech' => ['cta' => 'Ajukan proyek', 'url' => url('/tech'), 'points' => ['Pembuatan aplikasi web dan mobile', 'Penawaran dan invoice resmi', 'Pantau progres proyek']],
        'digital' => ['cta' => 'Lihat produk', 'url' => url('/digital'), 'points' => ['Template dan source code', 'E-book dan aset desain', 'Unduh langsung setelah bayar']],
        'market' => ['cta' => 'Jelajahi', 'url' => url('/market'), 'points' => ['Marketplace aplikasi siap pakai', 'Banyak seller terverifikasi', 'Transaksi aman']],
    ];
    $steps = [
        ['01', 'fas fa-user-plus', 'Daftar gratis', 'Buat akun dengan email. Satu akun dipakai untuk semua layanan.'],
        ['02', 'fas fa-compass', 'Pilih layanan', 'Ikuti kursus, beli produk digital, atau ajukan pembuatan aplikasi.'],
        ['03', 'fas fa-rocket', 'Mulai jalan', 'Belajar, bertransaksi, dan pantau semuanya dari dashboard dan aplikasi.'],
    ];
    $waText = fn (string $line) => $whatsapp ? $whatsapp . '?text=' . rawurlencode("Halo {$brand['name']}, saya tertarik dengan {$line}.") : null;
@endphp

@section('content')

    {{-- ======================= HERO ======================= --}}
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content reveal">
                <div class="hero-eyebrow">{{ $brand['name'] }} &middot; Ekosistem digital</div>
                <h1>Tumbuh<br>bersama {{ $brand['name'] }}</h1>
                <p class="hero-subtitle">
                    {{ $brand['description'] ?: 'Belajar skill digital, bayar kebutuhan harian, sampai membangun aplikasi untuk bisnismu, semuanya dalam satu tempat.' }}
                </p>
                <div class="hero-buttons">
                    <a href="{{ url('/courses') }}" class="btn-gold"><i class="fas fa-graduation-cap"></i> Mulai belajar</a>
                    @if ($whatsapp)
                        <a href="{{ $waText('pembuatan aplikasi') }}" class="btn-outline" target="_blank" rel="noopener">
                            <i class="fab fa-whatsapp"></i> Konsultasi aplikasi
                        </a>
                    @else
                        <a href="{{ url('/contact') }}" class="btn-outline"><i class="fas fa-envelope"></i> Hubungi kami</a>
                    @endif
                </div>
            </div>

            <div class="hero-visual reveal" aria-hidden="true">
                <div class="cards-track">
                    @for ($round = 0; $round < 2; $round++)
                        @foreach ($lines as $line)
                            <div class="floating-card">
                                <span class="card-icon"><i class="fas {{ $line['icon'] }}"></i></span>
                                <div class="card-title">{{ $line['name'] }}</div>
                                <div class="card-text">{{ $line['tagline'] }}</div>
                                @unless ($line['enabled'])
                                    <span class="rv-soon">Segera</span>
                                @endunless
                            </div>
                        @endforeach
                    @endfor
                </div>
            </div>
        </div>
    </section>

    {{-- ======================= ANGKA ======================= --}}
    <section class="stats">
        <div class="stats-container">
            <div class="stat-card reveal">
                <span class="stat-number">{{ number_format($stats['total_enrollments'], 0, ',', '.') }}</span>
                <div class="stat-label">Akses kursus aktif</div>
            </div>
            <div class="stat-card reveal">
                <span class="stat-number">{{ $stats['total_courses'] }}</span>
                <div class="stat-label">Kursus tersedia</div>
            </div>
            <div class="stat-card reveal">
                <span class="stat-number">{{ $stats['rating'] ? number_format($stats['rating'], 1, ',', '.') : $stats['total_categories'] }}</span>
                <div class="stat-label">{{ $stats['rating'] ? 'Rating rata-rata' : 'Kategori belajar' }}</div>
            </div>
            <div class="stat-card reveal">
                <span class="stat-number">{{ $stats['lines_active'] }}/{{ $stats['lines_total'] }}</span>
                <div class="stat-label">Layanan aktif</div>
            </div>
        </div>
    </section>

    {{-- ======================= LINI ======================= --}}
    <section class="rv-section" id="layanan">
        <div class="rv-container">
            <div class="section-header reveal">
                <span class="section-eyebrow">Layanan</span>
                <h2 class="section-title">Satu ekosistem, lima layanan</h2>
                <p class="section-sub">Mulai dari yang kamu butuhkan sekarang. Layanan lain menyusul bertahap.</p>
            </div>

            <div class="rv-lines-grid">
                @foreach ($lines as $key => $line)
                    @php
                        $info = $lineInfo[$key] ?? ['cta' => 'Lihat', 'url' => null, 'points' => []];
                        // Hanya lini yang sudah punya halaman yang diberi tombol buka (Academy dulu).
                        $url = $line['enabled'] ? $info['url'] : null;
                        $wa = ! $line['enabled'] || $key === 'tech' ? $waText($line['name']) : null;
                    @endphp
                    <div class="rv-line-card reveal {{ $line['enabled'] ? '' : 'is-soon' }}">
                        <div class="rv-line-head">
                            <span class="rv-line-icon"><i class="fas {{ $line['icon'] }}"></i></span>
                            @if ($line['enabled'])
                                <span class="rv-pill rv-pill-on">Aktif</span>
                            @else
                                <span class="rv-pill">Segera</span>
                            @endif
                        </div>
                        <h3>{{ $line['name'] }}</h3>
                        <p>{{ $line['tagline'] }}</p>
                        @if ($info['points'])
                            <ul>
                                @foreach ($info['points'] as $point)
                                    <li><i class="fas fa-check"></i> {{ $point }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="rv-line-foot">
                            @if ($url)
                                <a href="{{ $url }}" class="btn-gold">{{ $info['cta'] }} <i class="fas fa-arrow-right"></i></a>
                            @endif
                            @if ($wa)
                                <a href="{{ $wa }}" class="btn-ghost" target="_blank" rel="noopener">
                                    <i class="fab fa-whatsapp"></i> {{ $line['enabled'] ? 'Konsultasi' : 'Kabari saya' }}
                                </a>
                            @elseif (! $url)
                                <span class="rv-muted-text">Segera hadir</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================= KURSUS UNGGULAN ======================= --}}
    @if ($featuredCourses->count())
        <section class="rv-section rv-section-alt">
            <div class="rv-container">
                <div class="section-header reveal">
                    <span class="section-eyebrow">{{ $lines['academy']['name'] ?? 'Academy' }}</span>
                    <h2 class="section-title">Kursus unggulan</h2>
                    <p class="section-sub">Materi terstruktur dari dasar sampai siap kerja.</p>
                </div>

                <div class="rv-course-grid">
                    @foreach ($featuredCourses as $course)
                        <a href="{{ url('/courses/' . $course->slug) }}" class="course-card reveal">
                            <div class="course-card-img">
                                @if ($course->thumbnail)
                                    <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" loading="lazy"
                                        style="width:100%;height:100%;object-fit:cover;">
                                @else
                                    <i class="fas fa-book-open" style="color:var(--gold-primary);"></i>
                                @endif
                            </div>
                            <div class="course-card-body">
                                <span class="course-card-category">{{ $course->category->name ?? 'Kursus' }}</span>
                                <div class="course-card-title">{{ $course->title }}</div>
                                <div class="course-card-meta">
                                    @if ($course->level)
                                        <span><i class="fas fa-signal"></i> {{ $course->level->name }}</span>
                                    @endif
                                    @if ($course->duration)
                                        <span><i class="fas fa-clock"></i> {{ $course->duration }}</span>
                                    @endif
                                    @if ($course->certificate)
                                        <span><i class="fas fa-certificate"></i> Sertifikat</span>
                                    @endif
                                </div>
                            </div>
                            <div class="course-card-footer">
                                <span class="rv-muted-text"><i class="fas fa-users"></i> {{ number_format($course->enrollments_count, 0, ',', '.') }} siswa</span>
                                <span class="rv-muted-text"><i class="fas fa-star" style="color:var(--gold-primary);"></i>
                                    {{ number_format($course->reviews_avg_rating ?? 0, 1, ',', '.') }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="rv-center">
                    <a href="{{ url('/courses') }}" class="btn-outline">Lihat semua kursus <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================= CARA KERJA ======================= --}}
    <section class="rv-section">
        <div class="rv-container">
            <div class="section-header reveal">
                <span class="section-eyebrow">Cara kerja</span>
                <h2 class="section-title">Mulai dalam 3 langkah</h2>
            </div>
            <div class="rv-steps">
                @foreach ($steps as [$num, $icon, $title, $desc])
                    <div class="rv-step reveal">
                        <div class="rv-step-num">{{ $num }}</div>
                        <div class="rv-step-icon"><i class="{{ $icon }}"></i></div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================= KATEGORI ======================= --}}
    @if ($categories->count())
        <section class="rv-section rv-section-tight">
            <div class="rv-container">
                <div class="section-header reveal">
                    <span class="section-eyebrow">Topik belajar</span>
                    <h2 class="section-title">Kategori kursus</h2>
                </div>
                <div class="rv-cat-grid reveal">
                    @foreach ($categories as $cat)
                        <a href="{{ url('/courses?category=' . $cat->slug) }}" class="rv-cat">
                            <i class="fas {{ $cat->icon ?: 'fa-book' }}"></i>
                            <strong>{{ $cat->name }}</strong>
                            <small>{{ $cat->courses_count }} kursus</small>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ======================= TESTIMONI ======================= --}}
    @if ($testimonials->count())
        <section class="rv-section rv-section-tight">
            <div class="rv-container">
                <div class="section-header reveal">
                    <span class="section-eyebrow">Testimoni</span>
                    <h2 class="section-title">Kata mereka</h2>
                </div>
                <div class="rv-testi-grid">
                    @foreach ($testimonials as $t)
                        <figure class="rv-testi reveal">
                            <div class="stars">
                                @for ($s = 1; $s <= 5; $s++)
                                    <i class="fas fa-star {{ $s <= (int) $t->rating ? '' : 'empty' }}"></i>
                                @endfor
                            </div>
                            <blockquote>{{ $t->review }}</blockquote>
                            <figcaption>
                                @if ($t->image)
                                    <img src="{{ asset('storage/' . $t->image) }}" alt="{{ $t->name }}" loading="lazy">
                                @else
                                    <span class="rv-avatar-txt">{{ strtoupper(mb_substr($t->name, 0, 2)) }}</span>
                                @endif
                                <span>
                                    <strong>{{ $t->name }}</strong>
                                    @if ($t->title) <small>{{ $t->title }}</small> @endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ======================= FAQ ======================= --}}
    @if ($faqs->count())
        <section class="rv-section rv-section-tight">
            <div class="rv-container rv-narrow">
                <div class="section-header reveal">
                    <span class="section-eyebrow">FAQ</span>
                    <h2 class="section-title">Pertanyaan umum</h2>
                </div>
                <div class="rv-faq reveal">
                    @foreach ($faqs as $faq)
                        <details>
                            <summary>{{ $faq->question }} <i class="fas fa-chevron-down"></i></summary>
                            <div>{!! nl2br(e($faq->answer)) !!}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ======================= CTA ======================= --}}
    <section class="rv-section rv-section-tight">
        <div class="rv-container rv-narrow">
            <div class="rv-cta-box reveal">
                <span class="section-eyebrow">Mulai sekarang</span>
                <h2 class="section-title">Siap tumbuh bersama {{ $brand['name'] }}?</h2>
                <p class="section-sub">Daftar gratis dan pilih layanan yang kamu butuhkan.</p>
                <div class="rv-cta-buttons">
                    @auth
                        <a href="{{ route('user.dashboard') }}" class="btn-gold"><i class="fas fa-tachometer-alt"></i> Ke dashboard</a>
                    @else
                        <a href="{{ route('auth.register') }}" class="btn-gold"><i class="fas fa-user-plus"></i> Daftar gratis</a>
                        <a href="{{ url('/courses') }}" class="btn-outline">Lihat kursus</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

@endsection