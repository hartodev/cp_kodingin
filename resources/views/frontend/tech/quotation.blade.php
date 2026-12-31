@extends('frontend.layouts.app')

@section('title', 'Penawaran ' . $q->number)

@php
    $rp = fn ($v) => \App\Support\Money::format($v);
    $status = $q->effectiveStatus();
    $color = ['accepted' => '#22C55E', 'rejected' => '#EF4444', 'expired' => '#EF4444'][$status] ?? '#F59E0B';
@endphp

@section('content')
    <section style="padding:5rem 1.5rem 6rem;position:relative;z-index:2;">
        <div style="max-width:860px;margin:0 auto;">
            @if (session('success'))
                <div class="alert alert-success" style="margin-bottom:1.2rem;"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" style="margin-bottom:1.2rem;"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
            @endif

            <div style="padding:2.5rem;background:rgba(255,255,255,0.04);border:1px solid color-mix(in srgb, var(--gold-primary) 15%, transparent);border-radius:24px;">
                <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:2rem;">
                    <div>
                        <span class="section-eyebrow">Penawaran</span>
                        <h1 style="font-size:1.6rem;font-weight:900;margin:0.3rem 0;">{{ $q->title }}</h1>
                        <div style="font-family:monospace;color:var(--text-secondary);">{{ $q->number }}</div>
                    </div>
                    <div style="text-align:right;">
                        <span style="display:inline-block;padding:0.3rem 0.9rem;border-radius:999px;border:1px solid {{ $color }};color:{{ $color }};font-weight:700;font-size:0.8rem;">{{ $q->statusLabel() }}</span>
                        <div style="font-size:0.85rem;color:var(--text-secondary);margin-top:0.6rem;">
                            Untuk: <strong>{{ $q->client_name }}</strong>@if ($q->client_company), {{ $q->client_company }}@endif<br>
                            @if ($q->sent_at) Tanggal: @wib($q->sent_at, 'd M Y')<br> @endif
                            @if ($q->valid_until) Berlaku sampai: {{ $q->valid_until->format('d M Y') }} @endif
                        </div>
                    </div>
                </div>

                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                        <thead>
                            <tr style="text-align:left;color:var(--text-secondary);font-size:0.75rem;text-transform:uppercase;">
                                <th style="padding:0.6rem 0.4rem;">Item</th>
                                <th style="padding:0.6rem 0.4rem;width:90px;text-align:right;">Jumlah</th>
                                <th style="padding:0.6rem 0.4rem;width:140px;text-align:right;">Harga</th>
                                <th style="padding:0.6rem 0.4rem;width:150px;text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($q->items as $item)
                                <tr style="border-top:1px solid rgba(127,127,127,0.2);">
                                    <td style="padding:0.7rem 0.4rem;">{{ $item->description }}</td>
                                    <td style="padding:0.7rem 0.4rem;text-align:right;">{{ $item->qty }} {{ $item->unit }}</td>
                                    <td style="padding:0.7rem 0.4rem;text-align:right;">{{ $rp($item->unit_price) }}</td>
                                    <td style="padding:0.7rem 0.4rem;text-align:right;">{{ $rp($item->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="border-top:1px solid rgba(127,127,127,0.3);"><td colspan="3" style="padding:0.5rem 0.4rem;text-align:right;">Subtotal</td><td style="padding:0.5rem 0.4rem;text-align:right;">{{ $rp($q->subtotal) }}</td></tr>
                            @if ($q->discount) <tr><td colspan="3" style="padding:0.3rem 0.4rem;text-align:right;">Diskon</td><td style="padding:0.3rem 0.4rem;text-align:right;">-{{ $rp($q->discount) }}</td></tr> @endif
                            @if ($q->tax_percent) <tr><td colspan="3" style="padding:0.3rem 0.4rem;text-align:right;">Pajak {{ $q->tax_percent }}%</td><td style="padding:0.3rem 0.4rem;text-align:right;">{{ $rp($q->tax) }}</td></tr> @endif
                            <tr><td colspan="3" style="padding:0.6rem 0.4rem;text-align:right;font-weight:800;">Total</td><td style="padding:0.6rem 0.4rem;text-align:right;font-weight:900;font-size:1.1rem;">{{ $rp($q->total) }}</td></tr>
                            @if ($q->dp_percent > 0 && $q->dp_percent < 100)
                                <tr><td colspan="3" style="padding:0.3rem 0.4rem;text-align:right;color:var(--text-secondary);">DP {{ $q->dp_percent }}%</td><td style="padding:0.3rem 0.4rem;text-align:right;color:var(--text-secondary);">{{ $rp($q->dpAmount()) }}</td></tr>
                                <tr><td colspan="3" style="padding:0.3rem 0.4rem;text-align:right;color:var(--text-secondary);">Pelunasan</td><td style="padding:0.3rem 0.4rem;text-align:right;color:var(--text-secondary);">{{ $rp($q->total - $q->dpAmount()) }}</td></tr>
                            @endif
                        </tfoot>
                    </table>
                </div>

                @if ($q->notes)
                    <div style="margin-top:1.5rem;"><strong>Catatan</strong><div style="white-space:pre-line;color:var(--text-secondary);margin-top:0.3rem;">{{ $q->notes }}</div></div>
                @endif
                @if ($q->terms)
                    <div style="margin-top:1.2rem;"><strong>Syarat &amp; ketentuan</strong><div style="white-space:pre-line;color:var(--text-secondary);margin-top:0.3rem;font-size:0.88rem;">{{ $q->terms }}</div></div>
                @endif

                <div style="margin-top:2rem;padding-top:1.5rem;border-top:1px solid rgba(127,127,127,0.2);">
                    @if ($canRespond)
                        @auth
                            @if ($emailOk)
                                <form method="POST" action="{{ route('tech.quotation.accept', $q->public_token) }}" style="margin-bottom:0.8rem;">
                                    @csrf
                                    <input type="text" name="note" class="form-control" maxlength="255" placeholder="Catatan untuk kami (opsional)" style="margin-bottom:0.8rem;">
                                    <button type="submit" class="btn-gold"><i class="fas fa-check"></i> Setujui penawaran</button>
                                </form>
                                <form method="POST" action="{{ route('tech.quotation.reject', $q->public_token) }}" onsubmit="return confirm('Tolak penawaran ini?');">
                                    @csrf
                                    <button type="submit" class="btn-outline"><i class="fas fa-times"></i> Tolak</button>
                                </form>
                            @else
                                <div class="alert alert-info"><i class="fas fa-info-circle"></i> <span>Penawaran ini untuk {{ $q->client_email }}. Masuk dengan email tersebut untuk menyetujui.</span></div>
                            @endif
                        @else
                            <p style="color:var(--text-secondary);margin-bottom:1rem;">Untuk menyetujui, masuk atau daftar dengan email <strong>{{ $q->client_email }}</strong>.</p>
                            <a href="{{ route('auth.login') }}" class="btn-gold"><i class="fas fa-sign-in-alt"></i> Masuk</a>
                            <a href="{{ route('auth.register') }}" class="btn-outline"><i class="fas fa-user-plus"></i> Daftar</a>
                        @endauth
                    @elseif ($status === 'accepted')
                        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <span>Disetujui @if ($q->responded_at) pada @wib($q->responded_at, 'd M Y H:i') WIB @endif. Terima kasih!</span></div>
                    @elseif ($status === 'expired')
                        <div class="alert alert-danger"><i class="fas fa-clock"></i> <span>Masa berlaku penawaran sudah habis. Hubungi kami untuk penawaran baru.</span></div>
                    @else
                        <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <span>Penawaran ini ditolak.</span></div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection