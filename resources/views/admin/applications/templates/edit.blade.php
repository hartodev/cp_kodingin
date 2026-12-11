@extends('admin.layouts.app')

@section('title', 'Edit Template - ' . $template->name)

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

        textarea.code {
            font-family: Consolas, monospace;
            font-size: 12px;
            line-height: 1.45;
            white-space: pre;
            overflow: auto;
        }

        pre.help {
            background: #f1f3f5;
            padding: 12px;
            border-radius: 8px;
            overflow: auto;
            font-size: 12px;
        }
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>Edit Template: {{ $template->name }}
            <code>{{ $template->key }}</code>
            <span class="badge badge-active">{{ ucfirst($template->platform->value) }}</span>
            @foreach ($usedBy as $p)
                <span class="badge badge-active">Dipakai {{ $p }}</span>
            @endforeach
        </h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.templates.index', $application) }}">&larr; Kembali
            ke daftar template</a>
        <a class="btn btn-gray btn-sm"
            href="{{ route('admin.applications.templates.preview', ['application' => $application, 'template' => $template]) }}">Pratinjau</a>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    @if ($isDraft)
        <div class="state state-draft">
            Anda mengedit <strong>DRAFT v{{ $working->version_number }}</strong>.
            <div style="margin-top:8px">
                <form class="inline" method="POST"
                    action="{{ route('admin.applications.templates.freeze', [$application, $template]) }}"
                    onsubmit="return confirm('Bekukan v{{ $working->version_number }}? Isinya divalidasi ulang dan tidak dapat diubah lagi.')">
                    @csrf
                    <button class="btn btn-sm" type="submit">Bekukan Versi</button>
                </form>
                @if ($versions->count() > 1)
                    <form class="inline" method="POST"
                        action="{{ route('admin.applications.templates.discard', [$application, $template]) }}"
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
        <div class="alert alert-error">Periksa kembali isian Anda. Rincian galat ada di bawah masing-masing kotak.</div>
    @endif

    <form method="POST" action="{{ route('admin.applications.templates.update', [$application, $template]) }}"
        id="tpl-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="lock" value="{{ old('lock', $lock) }}">

        <div class="card" style="margin-bottom:16px">
            <div class="form-row">
                <label for="name">Nama Template</label>
                <input type="text" id="name" name="name" value="{{ old('name', $template->name) }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="2">{{ old('description', $template->description) }}</textarea>
                @error('description')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="preview_asset_id">Gambar Preview (asset bertipe Banner, opsional)</label>
                @php($curAsset = (string) old('preview_asset_id', $template->preview_asset_id))
                <select id="preview_asset_id" name="preview_asset_id">
                    <option value="">- tanpa gambar -</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" @selected($curAsset === (string) $asset->id)>{{ $asset->original_name }}
                        </option>
                    @endforeach
                </select>
                @error('preview_asset_id')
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
        </div>

        <div class="card" style="margin-bottom:16px">
            <h1>Isi Template (JSON)</h1>
            <div class="hint" style="margin-bottom:10px">
                Editor JSON ini bersifat sementara sampai Visual Layout Builder (Phase 8) tersedia. Semua isian divalidasi
                ketat saat disimpan.
                Komponen yang dipakai: <strong>{{ implode(', ', $working->supported_components ?? []) ?: '-' }}</strong>
                (dihitung otomatis).
            </div>

            <details style="margin-bottom:12px">
                <summary>Contoh struktur dan aturan</summary>
                <pre class="help">layout_config:
{
  "pages": {
    "home": {                                   // halaman "home" wajib ada
      "root": {                                 // root harus container: container, column, row, atau grid
        "id": "home_root",                      // huruf kecil, angka, _ (3-40), unik per halaman
        "type": "column",
        "props": { "gap": 12 },                 // properti sesuai Katalog Komponen
        "style": { "padding": {"top":16,"right":16,"bottom":16,"left":16},
                   "background": {"token": "surface"},
                   "width": {"mode": "fill"} },
        "responsive": { "tablet":  {"style": {...}, "visible": true},
                        "desktop": {"style": {...}, "visible": false} },
        "visible": true,
        "children": [ { "id": "t_one", "type": "text", "props": {"content": "Halo"} } ]
      }
    }
  }
}

style : width{mode:auto|fill|fixed|percent,value}, height{mode:auto|fixed,value}, padding, margin{top,right,bottom,left},
        align(start|center|end|stretch), background{color|token}, border{width,color|token}, radius, shadow(none|sm|md|lg)
token : primary, secondary, background, surface, text_primary, text_secondary, button, border, app_bar, navigation, success, warning, error
theme_config      : {"default_mode": "light" | "dark" | "system"}
navigation_config : {"primary": "bottom_nav", "secondary": null}   // mobile: bottom_nav, drawer | web: sidebar, header_menu</pre>
            </details>

            <div class="form-row">
                <label for="layout_config">layout_config</label>
                <textarea class="code" id="layout_config" name="layout_config" rows="26">{{ old('layout_config', $layoutJson) }}</textarea>
                @foreach ($errors->get('layout_config') as $message)
                    <div class="err">{{ $message }}</div>
                @endforeach
            </div>

            <div class="form-row">
                <label for="theme_config">theme_config</label>
                <textarea class="code" id="theme_config" name="theme_config" rows="4">{{ old('theme_config', $themeJson) }}</textarea>
                @foreach ($errors->get('theme_config') as $message)
                    <div class="err">{{ $message }}</div>
                @endforeach
            </div>

            <div class="form-row">
                <label for="navigation_config">navigation_config</label>
                <textarea class="code" id="navigation_config" name="navigation_config" rows="4">{{ old('navigation_config', $navJson) }}</textarea>
                @foreach ($errors->get('navigation_config') as $message)
                    <div class="err">{{ $message }}</div>
                @endforeach
            </div>

            <button class="btn" type="submit">{{ $isDraft ? 'Simpan Draft' : 'Simpan sebagai Draft Baru' }}</button>
            <button class="btn btn-gray" type="button" id="fmt">Rapikan JSON</button>
        </div>
    </form>

    <div class="card">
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
                    <th style="width:250px">Aksi</th>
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
                            <a class="btn btn-sm btn-gray"
                                href="{{ route('admin.applications.templates.preview', ['application' => $application, 'template' => $template, 'version' => $v->id]) }}">Pratinjau</a>
                            @if (!$isDraft && $v->status->value !== 'draft')
                                <form class="inline" method="POST"
                                    action="{{ route('admin.applications.templates.versions.restore', [$application, $template, $v]) }}">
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
        document.getElementById('fmt').addEventListener('click', function() {
            ['layout_config', 'theme_config', 'navigation_config'].forEach(function(id) {
                var el = document.getElementById(id);
                try {
                    el.value = JSON.stringify(JSON.parse(el.value), null, 2);
                } catch (e) {
                    alert('JSON pada ' + id + ' tidak valid: ' + e.message);
                }
            });
        });
    </script>
@endsection
