@extends('admin.layouts.app')

@section('title', 'Layout Builder - ' . $layout->name)

@section('content')
    <style>
        main {
            max-width: none !important;
        }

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
            margin-bottom: 12px;
        }

        .state-draft {
            background: #fff3bf;
            color: #e67700;
        }

        .state-frozen {
            background: #e7f5ff;
            color: #1971c2;
        }

        .lb-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 8px 12px;
            margin-bottom: 10px;
        }

        .lb-toolbar .sp {
            flex: 1;
        }

        .lb-toolbar input[type=text] {
            width: 200px;
        }

        .lb-btn {
            border: 1px solid #ced4da;
            background: #fff;
            border-radius: 6px;
            padding: 5px 10px;
            cursor: pointer;
            font-size: 13px;
        }

        .lb-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .lb-btn.lb-on {
            background: #1f3864;
            color: #fff;
            border-color: #1f3864;
        }

        .lb-btn.primary {
            background: #1f3864;
            color: #fff;
            border-color: #1f3864;
        }

        .lb-state {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .lb-dirty {
            background: #fff3bf;
            color: #e67700;
        }

        .lb-clean {
            background: #d3f9d8;
            color: #2b8a3e;
        }

        .lb-issues {
            background: #ffe3e3;
            color: #c92a2a;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .lb-issues ul {
            margin: 6px 0 0;
            padding-left: 18px;
        }

        .lb-issues a {
            color: #c92a2a;
        }

        .lb-grid {
            display: grid;
            grid-template-columns: 250px minmax(0, 1fr) 340px;
            gap: 12px;
            height: calc(100vh - 300px);
            min-height: 560px;
        }

        .lb-panel {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            overflow: auto;
            padding: 10px;
        }

        .lb-panel h2 {
            font-size: 14px;
            margin: 0 0 8px;
        }

        .lb-muted {
            color: #868e96;
            font-size: 13px;
        }

        .lb-cat {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #868e96;
            margin: 12px 0 4px;
        }

        .lb-comp {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 7px 9px;
            margin-bottom: 6px;
            cursor: grab;
            background: #f8f9fa;
        }

        .lb-comp:hover {
            border-color: #1f3864;
        }

        .lb-comp strong {
            display: block;
            font-size: 13px;
        }

        .lb-comp small {
            color: #868e96;
        }

        .lb-stage {
            background: #e9ecef;
            border-radius: 10px;
            padding: 16px;
            overflow: auto;
        }

        .lb-frame {
            background: #fff;
            border: 2px solid #343a40;
            border-radius: 14px;
            padding: 10px;
            margin: 0 auto;
            min-height: 300px;
            max-width: none;
        }

        .cv-node {
            position: relative;
            border: 1px dashed #adb5bd;
            border-radius: 6px;
            padding: 6px;
            background: rgba(31, 56, 100, .04);
            min-width: 0;
            cursor: pointer;
        }

        .cv-head {
            font-size: 11px;
            color: #495057;
            margin-bottom: 4px;
            word-break: break-word;
        }

        .cv-head span {
            color: #868e96;
            margin-left: 4px;
        }

        .cv-head .cv-sum {
            color: #1971c2;
        }

        .cv-empty {
            border: 1px dashed #ced4da;
            border-radius: 6px;
            padding: 12px;
            text-align: center;
            color: #adb5bd;
            font-size: 12px;
        }

        .cv-hidden {
            opacity: .35;
        }

        .cv-unknown {
            background: #fff3bf;
        }

        .cv-error {
            border-color: #c92a2a;
            border-style: solid;
        }

        .cv-selected {
            outline: 2px solid #e8590c;
            outline-offset: -1px;
        }

        .cv-dragging {
            opacity: .4;
        }

        .cv-drop-inside {
            outline: 2px solid #1971c2;
            outline-offset: -2px;
        }

        .cv-drop-before::before,
        .cv-drop-after::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            height: 4px;
            background: #1971c2;
            border-radius: 2px;
            z-index: 5;
        }

        .cv-drop-before::before {
            top: -4px;
        }

        .cv-drop-after::after {
            bottom: -4px;
        }

        .cv-nodrop {
            outline: 2px solid #c92a2a;
            outline-offset: -2px;
            cursor: not-allowed;
        }

        .lb-preview .cv-head,
        .lb-preview .cv-empty {
            display: none;
        }

        .lb-preview .cv-node {
            border-color: transparent;
            background: transparent;
        }

        .lb-preview .cv-selected {
            outline: none;
        }

        .lb-preview .cv-error {
            border-color: transparent;
        }

        .lb-sec {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .lb-sec-title {
            background: #f1f3f5;
            padding: 6px 10px;
            font-weight: bold;
            font-size: 13px;
            border-radius: 8px 8px 0 0;
        }

        .lb-sec-body {
            padding: 8px 10px;
        }

        .lb-field {
            margin-bottom: 8px;
        }

        .lb-field label {
            font-size: 12px;
            margin-bottom: 2px;
        }

        .lb-field input[type=text],
        .lb-field input[type=number],
        .lb-field select,
        .lb-field textarea {
            padding: 5px 7px;
            font-size: 13px;
        }

        .lb-inline {
            display: flex;
            gap: 4px;
            align-items: center;
            flex-wrap: wrap;
        }

        .lb-inline select,
        .lb-inline input[type=number] {
            width: auto;
            min-width: 70px;
            flex: 1;
        }

        .lb-inline input[type=color] {
            width: 42px;
            height: 30px;
            padding: 1px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }

        .lb-four {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px;
        }

        .lb-four input {
            width: 100%;
        }

        .lb-check {
            font-weight: normal;
            display: block;
            margin-bottom: 8px;
        }

        .lb-hint {
            color: #868e96;
            font-size: 11px;
            margin-top: 2px;
        }

        .lb-ro {
            background: #f1f3f5;
            border-radius: 6px;
            padding: 5px 8px;
            font-size: 13px;
        }

        .lb-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }

        .lb-errs {
            background: #ffe3e3;
            color: #c92a2a;
            border-radius: 8px;
            padding: 8px 10px 8px 24px;
            font-size: 12px;
            margin: 0 0 10px;
        }

        .lb-x {
            border: 1px solid #ced4da;
            background: #fff;
            border-radius: 6px;
            width: 28px;
            height: 28px;
            cursor: pointer;
        }

        textarea.lb-code {
            font-family: Consolas, monospace;
            font-size: 12px;
            white-space: pre;
        }

        .lb-bad {
            border-color: #c92a2a !important;
        }

        .lb-toast {
            position: fixed;
            right: 18px;
            bottom: 18px;
            background: #1f3864;
            color: #fff;
            padding: 10px 16px;
            border-radius: 8px;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s;
            max-width: 420px;
            z-index: 50;
            font-size: 13px;
        }

        .lb-toast.show {
            opacity: 1;
        }

        .lb-toast.bad {
            background: #c92a2a;
        }

        @media (max-width: 1100px) {
            .lb-grid {
                grid-template-columns: 1fr;
                height: auto;
            }

            .lb-panel {
                max-height: 420px;
            }
        }
    </style>

    <div class="card" style="margin-bottom:12px">
        <h1>Layout Builder: {{ $layout->name }}
            <code>{{ $layout->page_key }}</code>
            <span class="badge badge-active">{{ ucfirst($layout->platform->value) }}</span>
            <span class="badge badge-{{ $working->status->value }}" id="lb-version">{{ $isDraft ? 'DRAFT' : 'BEKU' }}
                v{{ $working->version_number }}</span>
        </h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.layouts.index', $application) }}">&larr; Kembali ke
            daftar layout</a>
        <a class="btn btn-gray btn-sm"
            href="{{ route('admin.applications.layouts.preview', ['application' => $application, 'layout' => $layout]) }}">Pratinjau
            Versi</a>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    @if ($isDraft)
        <div class="state state-draft">
            Anda mengedit <strong>DRAFT v{{ $working->version_number }}</strong>.
            <form class="inline" id="lb-freeze" method="POST"
                action="{{ route('admin.applications.layouts.freeze', [$application, $layout]) }}"
                onsubmit="return confirm('Bekukan v{{ $working->version_number }}? Isinya divalidasi penuh dan tidak dapat diubah lagi.')">
                @csrf
                <button class="btn btn-sm" type="submit">Bekukan Versi</button>
            </form>
            @if ($versions->count() > 1)
                <form class="inline" method="POST"
                    action="{{ route('admin.applications.layouts.discard', [$application, $layout]) }}"
                    onsubmit="return confirm('Buang draft ini? Perubahan di draft akan hilang.')">
                    @csrf
                    <button class="btn btn-sm btn-red" type="submit">Buang Draft</button>
                </form>
            @endif
        </div>
    @else
        <div class="state state-frozen">
            Anda melihat versi beku <strong>v{{ $working->version_number }}</strong>.
            Menyimpan perubahan akan membuat <strong>draft v{{ $working->version_number + 1 }}</strong>.
        </div>
    @endif

    @if (empty($config['components']))
        <div class="alert alert-error">
            Katalog komponen kosong. Jalankan <code>php artisan db:seed --class=ComponentDefinitionSeeder</code>.
        </div>
    @else
        <div class="lb-toolbar">
            <button type="button" class="lb-btn lb-bp" data-bp="mobile">Mobile</button>
            <button type="button" class="lb-btn lb-bp" data-bp="tablet">Tablet</button>
            <button type="button" class="lb-btn lb-bp" data-bp="desktop">Desktop</button>
            <button type="button" class="lb-btn" id="lb-undo" title="Ctrl+Z">Urungkan</button>
            <button type="button" class="lb-btn" id="lb-redo" title="Ctrl+Y">Ulangi</button>
            <button type="button" class="lb-btn" id="lb-preview-toggle">Mode Pratinjau</button>
            <span class="sp"></span>
            <span class="lb-state lb-clean" id="lb-status">Tersimpan</span>
            <input type="text" id="lb-note" maxlength="255" placeholder="Catatan perubahan (opsional)">
            <button type="button" class="lb-btn primary" id="lb-save" title="Ctrl+S">Simpan Draft</button>
        </div>

        <div class="lb-issues" id="lb-issues" style="display:none"></div>

        <div class="lb-grid">
            <aside class="lb-panel">
                <h2>Komponen</h2>
                <input type="text" id="lb-search" placeholder="Cari komponen..." style="margin-bottom:6px">
                <div class="lb-muted" style="margin-bottom:4px">Seret ke kanvas, atau klik untuk menambah ke komponen
                    terpilih.</div>
                <div id="lb-palette"></div>
            </aside>

            <section class="lb-panel lb-stage" id="lb-stage">
                <div class="lb-frame" id="lb-frame"></div>
            </section>

            <aside class="lb-panel">
                <h2>Properti</h2>
                <div id="lb-props"></div>
            </aside>
        </div>

        <div class="lb-toast" id="lb-toast"></div>
    @endif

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
                                href="{{ route('admin.applications.layouts.preview', ['application' => $application, 'layout' => $layout, 'version' => $v->id]) }}">Pratinjau</a>
                            @if (!$isDraft && $v->status->value !== 'draft')
                                <form class="inline" method="POST"
                                    action="{{ route('admin.applications.layouts.versions.restore', [$application, $layout, $v]) }}">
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

    @unless (empty($config['components']))
        <script type="application/json" id="lb-config">@json($config)</script>
        <script src="{{ asset('js/dynamic-platform/layout-builder.js') }}"></script>
    @endunless
@endsection
