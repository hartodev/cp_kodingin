@extends('admin.layouts.app')

@section('title', 'Edit Tema - ' . $theme->name)

@section('content')
    <style>
        .badge-published {
            background: #d3f9d8;
            color: #2b8a3e;
        }

        .badge-draft {
            background: #fff3bf;
            color: #e67700;
        }

        .badge-archived {
            background: #e9ecef;
            color: #495057;
        }

        .cols {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 16px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .cols {
                grid-template-columns: 1fr;
            }
        }

        .fields {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 12px;
            margin-bottom: 8px;
        }

        .fields input[type=color] {
            width: 100%;
            height: 38px;
            padding: 2px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #fff;
        }

        h2 {
            font-size: 16px;
            margin: 22px 0 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #dee2e6;
        }

        .sticky {
            position: sticky;
            top: 12px;
        }

        .state {
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
        }

        .state-draft {
            background: #fff3bf;
            color: #e67700;
        }

        .state-frozen {
            background: #e7f5ff;
            color: #1971c2;
        }

        /* Pratinjau langsung */
        .pv {
            background: var(--background);
            color: var(--text-primary);
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .pv-title {
            font-size: 11px;
            padding: 4px 10px;
            background: #e9ecef;
            color: #495057;
        }

        .pv-bar {
            background: var(--app-bar);
            color: #fff;
            padding: 10px 12px;
            font-weight: bold;
        }

        .pv-body {
            padding: 12px;
        }

        .pv-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--r);
            padding: 10px;
            margin-bottom: 10px;
        }

        .pv-sub {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .pv-btn {
            background: var(--button);
            color: #fff;
            border: 0;
            border-radius: var(--r);
            padding: 8px 12px;
        }

        .pv-nav {
            background: var(--navigation);
            border-top: 1px solid var(--border);
            padding: 8px 12px;
            font-size: 12px;
            color: var(--text-secondary);
        }
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>Edit Tema: {{ $theme->name }}
            <code>{{ $theme->key }}</code>
            <span class="badge badge-published">{{ ucfirst($theme->platform->value) }}</span>
            @if ($theme->is_default)
                <span class="badge badge-active">Default</span>
            @endif
        </h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.themes.index', $application) }}">&larr; Kembali ke
            daftar tema</a>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    @if ($isDraft)
        <div class="state state-draft">
            Anda mengedit <strong>DRAFT v{{ $working->version_number }}</strong>.
            <div style="margin-top:8px">
                <form class="inline" method="POST"
                    action="{{ route('admin.applications.themes.freeze', [$application, $theme]) }}"
                    onsubmit="return confirm('Bekukan v{{ $working->version_number }}? Versi beku tidak dapat diubah lagi.')">
                    @csrf
                    <button class="btn btn-sm" type="submit">Bekukan Versi</button>
                </form>
                @if ($versions->count() > 1)
                    <form class="inline" method="POST"
                        action="{{ route('admin.applications.themes.discard', [$application, $theme]) }}"
                        onsubmit="return confirm('Buang draft ini? Perubahan di draft akan hilang.')">
                        @csrf
                        <button class="btn btn-sm btn-red" type="submit">Buang Draft</button>
                    </form>
                @endif
            </div>
        </div>
    @else
        <div class="state state-frozen">
            Anda melihat versi beku <strong>v{{ $working->version_number }}</strong>.
            Menyimpan perubahan akan membuat <strong>draft v{{ $working->version_number + 1 }}</strong>.
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error">Periksa kembali isian Anda.</div>
    @endif

    <div class="cols">
        {{-- ================= FORM ================= --}}
        <div class="card">
            <form method="POST" action="{{ route('admin.applications.themes.update', [$application, $theme]) }}"
                id="theme-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="lock" value="{{ old('lock', $lock) }}">

                <div class="form-row">
                    <label for="name">Nama Tema</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $theme->name) }}">
                    @error('name')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="change_note">Catatan Perubahan (opsional)</label>
                    <input type="text" id="change_note" name="change_note" value="{{ old('change_note') }}">
                    @error('change_note')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                @foreach (['light' => 'Warna: Light Mode', 'dark' => 'Warna: Dark Mode'] as $mode => $modeLabel)
                    <h2>{{ $modeLabel }}</h2>
                    <div class="fields">
                        @foreach ($colors as $key => $label)
                            <div>
                                <label>{{ $label }}</label>
                                <input type="color" name="tokens[{{ $mode }}][colors][{{ $key }}]"
                                    value="{{ old("tokens.{$mode}.colors.{$key}", $tokens[$mode]['colors'][$key]) }}"
                                    data-mode="{{ $mode }}" data-key="{{ $key }}">
                                @error("tokens.{$mode}.colors.{$key}")
                                    <div class="err">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach

                @foreach ($groups as $gKey => $group)
                    <h2>{{ $group['label'] }}</h2>
                    <div class="fields">
                        @foreach ($group['fields'] as $fKey => $spec)
                            @php($val = old("tokens.{$gKey}.{$fKey}", $tokens[$gKey][$fKey]))
                            <div>
                                <label>{{ $spec['label'] }}</label>

                                @if ($spec['type'] === 'select')
                                    <select name="tokens[{{ $gKey }}][{{ $fKey }}]">
                                        @foreach ($spec['options'] as $opt)
                                            <option value="{{ $opt }}" @selected((string) $val === (string) $opt)>
                                                {{ $opt }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($spec['type'] === 'text')
                                    <input type="text" name="tokens[{{ $gKey }}][{{ $fKey }}]"
                                        value="{{ $val }}" maxlength="60">
                                @else
                                    <input type="number" name="tokens[{{ $gKey }}][{{ $fKey }}]"
                                        value="{{ $val }}" min="{{ $spec['min'] }}" max="{{ $spec['max'] }}"
                                        step="{{ $spec['type'] === 'int' ? 1 : 0.1 }}">
                                @endif

                                @error("tokens.{$gKey}.{$fKey}")
                                    <div class="err">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach

                <div style="margin-top:20px">
                    <button class="btn"
                        type="submit">{{ $isDraft ? 'Simpan Draft' : 'Simpan sebagai Draft Baru' }}</button>
                </div>
            </form>
        </div>

        {{-- ================= PRATINJAU ================= --}}
        <div class="sticky">
            @foreach (['light' => 'Pratinjau Light', 'dark' => 'Pratinjau Dark'] as $mode => $title)
                <div class="pv" id="pv-{{ $mode }}">
                    <div class="pv-title">{{ $title }}</div>
                    <div class="pv-bar">{{ $application->name }}</div>
                    <div class="pv-body">
                        <div class="pv-card">
                            <strong>Judul Kartu</strong>
                            <div class="pv-sub">Teks sekunder contoh</div>
                        </div>
                        <button type="button" class="pv-btn">Tombol</button>
                        <span style="color:var(--success)">Sukses</span>
                        <span style="color:var(--warning)">Peringatan</span>
                        <span style="color:var(--error)">Error</span>
                    </div>
                    <div class="pv-nav">Navigasi</div>
                </div>
            @endforeach
            <div class="hint">Pratinjau memakai warna, font, ukuran body, dan radius dari isian form. Belum tersimpan
                sebelum Anda menekan tombol simpan.</div>
        </div>
    </div>

    {{-- ================= RIWAYAT VERSI ================= --}}
    <div class="card" style="margin-top:16px">
        <h1>Riwayat Versi</h1>
        <table>
            <thead>
                <tr>
                    <th>Versi</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Dibuat Oleh</th>
                    <th>Dibuat</th>
                    <th>Dibekukan</th>
                    <th style="width:170px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($versions as $v)
                    <tr>
                        <td>v{{ $v->version_number }}</td>
                        <td><span class="badge badge-{{ $v->status->value }}">{{ ucfirst($v->status->value) }}</span></td>
                        <td>{{ $v->change_note ?? '-' }}</td>
                        <td>{{ $v->creator?->name ?? '-' }}</td>
                        <td>{{ $v->created_at->format('d M Y H:i') }}</td>
                        <td>{{ $v->published_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td>
                            @if (!$isDraft && $v->status->value !== 'draft')
                                <form class="inline" method="POST"
                                    action="{{ route('admin.applications.themes.versions.restore', [$application, $theme, $v]) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-gray" type="submit">Pulihkan sebagai Draft</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <script>
        (function() {
            const form = document.getElementById('theme-form');

            function apply() {
                const font = form.querySelector('[name="tokens[typography][font_family]"]');
                const body = form.querySelector('[name="tokens[typography][body_size]"]');
                const radius = form.querySelector('[name="tokens[radius][md]"]');

                ['light', 'dark'].forEach(function(mode) {
                    const box = document.getElementById('pv-' + mode);

                    form.querySelectorAll('input[data-mode="' + mode + '"]').forEach(function(input) {
                        box.style.setProperty('--' + input.dataset.key.replace(/_/g, '-'), input.value);
                    });

                    if (font && font.value) {
                        box.style.fontFamily = font.value + ', sans-serif';
                    }
                    if (body && body.value) {
                        box.style.fontSize = body.value + 'px';
                    }
                    if (radius && radius.value !== '') {
                        box.style.setProperty('--r', radius.value + 'px');
                    }
                });
            }

            form.addEventListener('input', apply);
            apply();
        })();
    </script>
@endsection
