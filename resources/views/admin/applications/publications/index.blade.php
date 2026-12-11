@extends('admin.layouts.app')

@section('title', 'Publikasi - ' . $application->name)

@section('content')
@php
    $issueText = fn($issue) => is_array($issue) ? (($issue['section'] ?? '') !== '' ? $issue['section'] . ': ' : '') . ($issue['message'] ?? json_encode($issue)) : (string) $issue;
    $enumValue = fn($value) => $value instanceof \BackedEnum ? $value->value : (string) $value;
    $fmtDate = fn($date) => $date ? \Illuminate\Support\Carbon::parse($date)->timezone(config('app.timezone'))->format('d M Y H:i') : '-';
@endphp

<div class="card" style="border-radius:12px;">
    <div class="card-body" style="padding:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:8px;">
            <div>
                <h4 style="margin:0; font-weight:700;">Publikasi Konfigurasi</h4>
                <div style="color:#6b7280; font-size:14px;">
                    Aplikasi <strong>{{ $application->name }}</strong> (key <code>{{ $application->key }}</code>).
                    Perubahan Tema, Navigasi, Template, Layout, dan Data Source baru sampai ke pengguna setelah dipublikasikan.
                </div>
            </div>
            <a href="{{ route('admin.applications.index') }}" class="btn btn-secondary">Kembali</a>
        </div>

        @if (session('success'))
            <div style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; border-radius:8px; padding:10px 14px; margin:12px 0;">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div style="background:#fef2f2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:10px 14px; margin:12px 0;">{{ session('error') }}</div>
        @endif

        @foreach ($platforms as $platform => $info)
            <div style="border:1px solid #e5e7eb; border-radius:10px; padding:18px; margin-top:18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <h5 style="margin:0; font-weight:700;">{{ $info['label'] }}</h5>
                    <div>
                        @if ($info['active'])
                            <span style="background:#dcfce7; color:#166534; border-radius:20px; padding:3px 10px; font-size:13px;">
                                Aktif: v{{ $info['active']->version_number }}
                                - {{ $fmtDate($info['active']->published_at) }}
                            </span>
                        @else
                            <span style="background:#f3f4f6; color:#374151; border-radius:20px; padding:3px 10px; font-size:13px;">Belum pernah dipublikasikan</span>
                        @endif

                        @if ($info['identical'])
                            <span style="background:#e0f2fe; color:#075985; border-radius:20px; padding:3px 10px; font-size:13px;">Sudah terbaru</span>
                        @elseif ($info['errors'] === [])
                            <span style="background:#fef3c7; color:#92400e; border-radius:20px; padding:3px 10px; font-size:13px;">Ada perubahan siap dipublikasikan</span>
                        @endif
                    </div>
                </div>

                @if ($info['errors'] !== [])
                    <div style="margin-top:12px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px 14px;">
                        <strong style="color:#991b1b;">Masalah (harus diperbaiki dulu):</strong>
                        <ul style="margin:6px 0 0 18px; color:#991b1b;">
                            @foreach ($info['errors'] as $issue)
                                <li>{{ $issueText($issue) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($info['warnings'] !== [])
                    <div style="margin-top:12px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:10px 14px;">
                        <strong style="color:#92400e;">Peringatan (tidak menghalangi):</strong>
                        <ul style="margin:6px 0 0 18px; color:#92400e;">
                            @foreach ($info['warnings'] as $issue)
                                <li>{{ $issueText($issue) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($info['summary'])
                    <div style="margin-top:12px; font-size:14px; color:#374151;">
                        <div><strong>Template:</strong> {{ $info['summary']['template'] ?? '-' }} &nbsp; <strong>Tema:</strong> {{ $info['summary']['theme'] ?? '-' }}</div>
                        <div><strong>Navigasi:</strong> {{ implode(', ', $info['summary']['navigation'] ?? []) ?: '-' }}</div>
                        <div><strong>Halaman:</strong> {{ implode(', ', $info['summary']['pages'] ?? []) ?: '-' }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.applications.publications.publish', [$application, $platform]) }}"
                      style="display:flex; gap:8px; flex-wrap:wrap; margin-top:14px;"
                      onsubmit="return confirm('Publikasikan konfigurasi {{ $platform }}? Pengguna akan menerima versi baru.');">
                    @csrf
                    <input type="text" name="change_note" maxlength="255" class="form-control"
                           placeholder="Catatan perubahan (opsional), misal: menu Blog ditambahkan"
                           style="flex:1; min-width:240px;" @disabled(! $info['can_publish'])>
                    <button type="submit" class="btn btn-primary" @disabled(! $info['can_publish'])>
                        Publikasikan {{ $platform }}
                    </button>
                </form>

                <div style="margin-top:8px; font-size:12px; color:#6b7280;">
                    Endpoint: <a href="{{ $info['config_url'] }}" target="_blank" rel="noopener">{{ $info['config_url'] }}</a>
                </div>

                @if ($info['history']->isNotEmpty())
                    <div style="margin-top:16px; overflow-x:auto;">
                        <table class="table" style="width:100%; font-size:14px;">
                            <thead>
                                <tr>
                                    <th>Versi</th>
                                    <th>Aksi</th>
                                    <th>Waktu</th>
                                    <th>Oleh</th>
                                    <th>Catatan</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($info['history'] as $pub)
                                    @php $isActive = $info['active'] && $info['active']->id === $pub->id; @endphp
                                    <tr>
                                        <td><strong>v{{ $pub->version_number }}</strong> @if ($isActive)<span style="color:#166534;">(aktif)</span>@endif</td>
                                        <td>{{ $enumValue($pub->action) }}</td>
                                        <td>{{ $fmtDate($pub->published_at) }}</td>
                                        <td>{{ $pub->publisher->name ?? '-' }}</td>
                                        <td>{{ $pub->change_note ?? '-' }}</td>
                                        <td style="text-align:right;">
                                            @unless ($isActive)
                                                <form method="POST" action="{{ route('admin.applications.publications.rollback', [$application, $pub]) }}"
                                                      onsubmit="return confirm('Kembalikan ke isi v{{ $pub->version_number }}?');" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Rollback</button>
                                                </form>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection