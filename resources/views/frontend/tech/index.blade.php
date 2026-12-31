@extends('frontend.layouts.app')

@section('title', $line['name'] ?? 'Rinova Tech')
@section('meta_description', 'Jasa pembuatan aplikasi web dan mobile: konsultasi gratis, penawaran resmi, invoice DP dan pelunasan, progres proyek bisa dipantau.')

@php
    $features = [
        ['fas fa-comments', 'Konsultasi gratis', 'Ceritakan ide aplikasimu. Kami bantu tentukan fitur dan perkiraan biaya.'],
        ['fas fa-file-invoice', 'Penawaran resmi', 'Rincian item, harga, dan masa berlaku jelas. Setujui langsung dari link.'],
        ['fas fa-qrcode', 'DP dan pelunasan', 'Pembayaran bertahap lewat QRIS dengan invoice resmi.'],
        ['fas fa-tasks', 'Pantau progres', 'Lihat tahapan pengerjaan proyek dari dashboard dan aplikasi.'],
    ];
    $fieldStyle = 'margin-bottom:1rem;';
@endphp

@section('content')
    <section style="padding:5rem 3rem 3rem;position:relative;z-index:2;">
        <div style="max-width:1100px;margin:0 auto;">
            <div class="reveal" style="text-align:center;margin-bottom:3rem;">
                <span class="section-eyebrow">{{ $line['name'] ?? 'Rinova Tech' }}</span>
                <h1 class="section-title">Bangun aplikasi untuk bisnismu</h1>
                <p class="section-sub" style="margin:0 auto;">{{ $line['tagline'] ?? 'Jasa pembuatan aplikasi web dan mobile.' }}</p>
            </div>

            <div class="rv-steps" style="margin-bottom:4rem;">
                @foreach ($features as [$icon, $title, $desc])
                    <div class="rv-step reveal">
                        <div class="rv-step-icon"><i class="{{ $icon }}"></i></div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $desc }}</p>
                    </div>
                @endforeach
            </div>

            <div class="reveal" id="konsultasi"
                style="max-width:760px;margin:0 auto;padding:2.5rem;background:rgba(255,255,255,0.04);border:1px solid color-mix(in srgb, var(--gold-primary) 15%, transparent);border-radius:24px;">
                <h2 style="font-size:1.3rem;font-weight:800;margin-bottom:0.5rem;">Ajukan konsultasi</h2>
                <p style="font-size:0.88rem;color:var(--text-secondary);margin-bottom:1.5rem;">Gratis, tanpa komitmen. Kami balas maksimal 1x24 jam kerja.</p>

                @if (session('success'))
                    <div class="alert alert-success" style="margin-bottom:1.5rem;"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" style="margin-bottom:1.5rem;"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('tech.store') }}">
                    @csrf
                    <div style="position:absolute;left:-9999px;" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">Nama <span style="color:#EF4444;">*</span></label>
                            <input type="text" name="name" class="form-control" required maxlength="120" value="{{ old('name', auth()->user()?->name) }}">
                        </div>
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">Email <span style="color:#EF4444;">*</span></label>
                            <input type="email" name="email" class="form-control" required maxlength="191" value="{{ old('email', auth()->user()?->email) }}">
                        </div>
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">WhatsApp <span style="color:#EF4444;">*</span></label>
                            <input type="text" name="whatsapp" class="form-control" required maxlength="30" placeholder="0812..." value="{{ old('whatsapp') }}">
                        </div>
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">Perusahaan / usaha</label>
                            <input type="text" name="company" class="form-control" maxlength="120" value="{{ old('company') }}">
                        </div>
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">Layanan <span style="color:#EF4444;">*</span></label>
                            <select name="service" class="form-control" required>
                                <option value="">Pilih...</option>
                                @foreach ($services as $k => $v)
                                    <option value="{{ $k }}" {{ old('service') === $k ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">Perkiraan anggaran</label>
                            <select name="budget" class="form-control">
                                <option value="">Pilih...</option>
                                @foreach ($budgets as $k => $v)
                                    <option value="{{ $k }}" {{ old('budget') === $k ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="{{ $fieldStyle }}">
                            <label class="form-label">Target selesai</label>
                            <select name="timeline" class="form-control">
                                <option value="">Pilih...</option>
                                @foreach ($timelines as $k => $v)
                                    <option value="{{ $k }}" {{ old('timeline') === $k ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kebutuhan aplikasi <span style="color:#EF4444;">*</span></label>
                        <textarea name="description" class="form-control" rows="6" required minlength="20" maxlength="5000"
                            placeholder="Contoh: aplikasi kasir untuk 3 cabang, ada laporan harian, login karyawan, cetak struk...">{{ old('description') }}</textarea>
                    </div>

                    <button type="submit" class="btn-gold" style="width:100%;"><i class="fas fa-paper-plane"></i> Kirim permintaan</button>
                    <p style="font-size:0.78rem;color:var(--text-secondary);margin-top:0.8rem;">
                        Data kamu hanya dipakai untuk menghubungi soal permintaan ini. Lihat <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.
                    </p>
                </form>
            </div>
        </div>
    </section>
@endsection