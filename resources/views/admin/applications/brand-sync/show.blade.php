@extends('admin.layouts.app')

@section('title', 'Sinkron Brand - ' . $application->name)

@php
    $b = $plan['brand'];
    $result = session('brand_sync_result');
    $labels = ['name' => 'Nama', 'mobile_name' => 'Nama mobile', 'web_name' => 'Nama web', 'short_name' => 'Nama pendek', 'tagline' => 'Tagline'];
@endphp

@section('content')
<style>
    .bs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
    @media (max-width: 900px) { .bs-grid { grid-template-columns: 1fr; } }
    .bs-swatch { display: inline-block; width: 16px; height: 16px; border-radius: 4px; border: 1px solid #ced4da; vertical-align: -3px; margin-right: 4px; }
    .bs-logo { max-height: 56px; max-width: 200px; background: #f1f3f5; border: 1px solid #dee2e6; border-radius: 6px; padding: 4px; }
    .bs-diff td, .bs-diff th { font-size: 13px; }
    .bs-new { color: #2b8a3e; font-weight: 600; }
    .bs-opt { display: flex; gap: 8px; align-items: flex-start; margin-bottom: 8px; }
    .bs-opt input { margin-top: 3px; }
    .bs-warn { background: #fff3bf; color: #e67700; padding: 10px 14px; border-radius: 8px; margin-bottom: 8px; }
    .bs-done { background: #ebfbee; color: #2b8a3e; padding: 10px 14px; border-radius: 8px; margin-bottom: 6px; }
</style>

<div class="card" style="margin-bottom:16px">
    <h1>Sinkron Brand: {{ $application->name }} <code>{{ $application->key }}</code></h1>
    <p class="hint">Menyalin nama, logo, favicon, dan warna dari <strong>Pengaturan &gt; Identitas</strong> ke aplikasi ini.
        Perubahan baru sampai ke aplikasi Flutter setelah dipublikasikan.</p>
    <div class="toolbar">
        <div>
            <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Daftar aplikasi</a>
            <a class="btn btn-gray btn-sm" href="{{ route('admin.settings.index') }}#identitas">Buka Pengaturan</a>
            <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.assets.index', $application) }}">Asset &amp; Branding</a>
            <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.publications.index', $application) }}">Publikasi</a>
        </div>
    </div>
</div>

@if (session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

@if ($result)
    <div class="card" style="margin-bottom:16px">
        <h1>Hasil sinkron</h1>
        @forelse ($result['changes'] as $c)
            <div class="bs-done">{{ $c }}</div>
        @empty
            <div class="hint">Tidak ada perubahan.</div>
        @endforelse
        @foreach ($result['warnings'] as $w)
            <div class="bs-warn">{{ $w }}</div>
        @endforeach
        @if (! empty($result['changes']) && empty($result['published']))
            <p style="margin-top:10px"><a class="btn" href="{{ route('admin.applications.publications.index', $application) }}">Lanjut ke Publikasi</a></p>
        @endif
    </div>
@endif

<div class="bs-grid">
    <div class="card">
        <h1>Dari Pengaturan</h1>
        <table class="bs-diff">
            <tr><th style="width:140px">Nama</th><td><strong>{{ $b['name'] }}</strong></td></tr>
            <tr><th>Tagline</th><td>{{ $b['tagline'] ?: '-' }}</td></tr>
            <tr><th>Logo</th><td>
                @if ($b['logo_url']) <img class="bs-logo" src="{{ $b['logo_url'] }}" alt=""> @else - @endif
                @if ($b['logo_path'] && ! $plan['logo']) <div class="err">Tidak bisa dipakai di aplikasi.</div> @endif
            </td></tr>
            <tr><th>Favicon</th><td>
                @if ($b['favicon_url']) <img class="bs-logo" src="{{ $b['favicon_url'] }}" alt="" style="max-height:32px"> @else - @endif
            </td></tr>
            <tr><th>Warna</th><td>
                <span class="bs-swatch" style="background:{{ $b['colors']['primary'] }}"></span>{{ $b['colors']['primary'] }}
                &nbsp; <span class="bs-swatch" style="background:{{ $b['colors']['secondary'] }}"></span>{{ $b['colors']['secondary'] }}
                @unless ($b['colors']['custom']) <span class="hint">(bawaan)</span> @endunless
            </td></tr>
        </table>

        @foreach ($plan['warnings'] as $w)
            <div class="bs-warn" style="margin-top:10px">{{ $w }}</div>
        @endforeach
    </div>

    <div class="card">
        <h1>Yang akan berubah</h1>
        <table class="bs-diff">
            <thead><tr><th>Bagian</th><th>Sekarang</th><th>Menjadi</th></tr></thead>
            <tbody>
                @foreach ($plan['identity']['target'] as $key => $value)
                    @php $now = $plan['identity']['current'][$key] ?? null; @endphp
                    <tr>
                        <td>{{ $labels[$key] ?? $key }}</td>
                        <td>{{ $now ?: '-' }}</td>
                        <td class="{{ (string) $now !== (string) $value ? 'bs-new' : '' }}">{{ $value ?: '-' }}</td>
                    </tr>
                @endforeach
                @foreach ($plan['themes'] as $platform => $t)
                    <tr>
                        <td>Tema {{ $platform }}</td>
                        @if ($t['theme'])
                            <td>
                                {{ $t['theme']->name }} v{{ $t['latest']?->version_number }}<br>
                                @foreach (['primary', 'button', 'app_bar'] as $k)
                                    <span class="bs-swatch" style="background:{{ $t['before']['light'][$k] }}" title="{{ $k }} {{ $t['before']['light'][$k] }}"></span>
                                @endforeach
                            </td>
                            <td class="{{ $t['changed'] ? 'bs-new' : '' }}">
                                @if ($t['changed'])
                                    draft baru<br>
                                    @foreach (['primary', 'button', 'app_bar'] as $k)
                                        <span class="bs-swatch" style="background:{{ $t['after']['light'][$k] }}" title="{{ $k }} {{ $t['after']['light'][$k] }}"></span>
                                    @endforeach
                                @else
                                    sudah sama
                                @endif
                            </td>
                        @else
                            <td colspan="2" class="hint">belum ada tema untuk platform ini</td>
                        @endif
                    </tr>
                @endforeach
                <tr>
                    <td>Aset</td>
                    <td colspan="2">
                        {{ $plan['logo'] ? 'Logo ke slot Logo, Logo Login, Logo Splash, Logo Loading.' : 'Logo tidak diubah.' }}
                        {{ $plan['favicon'] ? 'Favicon ke slot Favicon (web) dan Ikon Aplikasi.' : '' }}
                    </td>
                </tr>
            </tbody>
        </table>

        <form method="POST" action="{{ route('admin.applications.brand-sync.run', $application) }}" style="margin-top:16px"
            onsubmit="return confirm('Jalankan sinkron brand ke {{ $application->key }}?')">
            @csrf
            <label class="bs-opt"><input type="checkbox" name="identity" value="1" checked> <span>Nama dan tagline aplikasi</span></label>
            <label class="bs-opt"><input type="checkbox" name="assets" value="1" checked> <span>Logo, favicon, dan ikon aplikasi</span></label>
            <label class="bs-opt"><input type="checkbox" name="theme" value="1" checked> <span>Warna tema (dibuat sebagai draft baru, tema lama tetap tersimpan di riwayat)</span></label>
            <label class="bs-opt"><input type="checkbox" name="freeze" value="1" checked> <span>Langsung bekukan draft warna (supaya bisa dipublikasikan)</span></label>
            <label class="bs-opt"><input type="checkbox" name="publish" value="1"> <span><strong>Langsung publikasikan</strong> ke aplikasi (mobile, dan web kalau sudah pernah dipublikasikan)</span></label>
            <button class="btn" type="submit">Jalankan Sinkron</button>
        </form>
    </div>
</div>
@endsection