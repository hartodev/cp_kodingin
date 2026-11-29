@extends('admin.layouts.app')

@section('title', 'Edit Menu - ' . $menu->name)

@section('content')
    <style>
        .nav-row {
            display: grid;
            grid-template-columns: 28px 110px 1.2fr 130px 130px 1.4fr 80px auto;
            gap: 8px;
            align-items: start;
            padding: 8px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 8px;
            background: #fff;
        }

        .nav-row.sub {
            margin-left: 36px;
            background: #f8f9fa;
        }

        .nav-row .idx {
            font-size: 12px;
            color: #868e96;
            padding-top: 10px;
            text-align: center;
        }

        .nav-row .acts {
            display: flex;
            gap: 4px;
        }

        .nav-head {
            display: grid;
            grid-template-columns: 28px 110px 1.2fr 130px 130px 1.4fr 80px auto;
            gap: 8px;
            font-size: 12px;
            font-weight: bold;
            color: #495057;
            padding: 0 8px 6px;
        }

        @media (max-width: 1000px) {
            .nav-head {
                display: none;
            }

            .nav-row {
                grid-template-columns: 1fr 1fr;
            }

            .nav-row.sub {
                margin-left: 12px;
            }
        }

        .nav-row input[type=text],
        .nav-row select {
            padding: 7px 8px;
        }

        .btn-xs {
            padding: 4px 8px;
            font-size: 12px;
        }

        pre.json {
            background: #f1f3f5;
            padding: 12px;
            border-radius: 8px;
            overflow: auto;
            font-size: 12px;
            max-height: 360px;
        }

        .counter {
            color: #495057;
            margin: 8px 0 12px;
        }
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>Edit Menu: {{ $menu->name }}
            <code>{{ $menu->key }}</code>
            <span class="badge badge-active">{{ ucfirst($menu->platform->value) }}</span>
        </h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.navigation.index', $application) }}">&larr; Kembali
            ke daftar menu</a>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error">Periksa kembali isian Anda.</div>
    @endif
    @error('items')
        <div class="alert alert-error">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('admin.applications.navigation.update', [$application, $menu]) }}" id="nav-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="lock" value="{{ old('lock', $lock) }}">

        <div class="card" style="margin-bottom:16px">
            <div class="form-row">
                <label for="name">Nama Menu</label>
                <input type="text" id="name" name="name" value="{{ old('name', $menu->name) }}">
                @error('name')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <label for="status">Status</label>
                @php($curStatus = old('status', $menu->status->value))
                <select id="status" name="status">
                    <option value="active" @selected($curStatus === 'active')>Active</option>
                    <option value="inactive" @selected($curStatus === 'inactive')>Inactive</option>
                </select>
                @error('status')
                    <div class="err">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="card" style="margin-bottom:16px">
            <h1>Item Menu</h1>
            <div class="hint">
                {{ $def['label'] }}: minimal {{ $def['min_items'] }} item utama, maksimal {{ $def['max_items'] }} item
                {{ $def['max_depth'] < 2 ? '(tanpa sub-menu)' : '(boleh 1 tingkat sub-menu)' }}.
                Sub-menu otomatis menjadi anak dari item Utama tepat di atasnya.
                Page key harus sama dengan page key layout yang nanti dibuat; kecocokannya diperiksa saat Publish.
            </div>
            <div class="counter">Jumlah item: <strong id="count">0</strong> / {{ $def['max_items'] }}</div>

            <div class="nav-head">
                <span>#</span><span>Level</span><span>Label</span><span>Ikon</span><span>Tujuan</span><span>Page key /
                    URL</span><span>Tampil</span><span>Aksi</span>
            </div>

            <div id="rows">
                @php($rows = old('items', $rows))
                @foreach ($rows as $i => $row)
                    @php($level = (string) ($row['level'] ?? '0'))
                    @php($type = $row['type'] ?? 'page')
                    @php($visible = (string) ($row['visible'] ?? '1') === '1' || ($row['visible'] ?? false) === true)
                    <div class="nav-row {{ $level === '1' ? 'sub' : '' }}" data-row>
                        <span class="idx">{{ $loop->iteration }}</span>
                        <input type="hidden" data-f="id" value="{{ $row['id'] ?? '' }}">

                        <div>
                            <select data-f="level">
                                <option value="0" @selected($level === '0')>Utama</option>
                                @if ($def['max_depth'] > 1)
                                    <option value="1" @selected($level === '1')>Sub-menu</option>
                                @endif
                            </select>
                            @error("items.$i.level")
                                <div class="err">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <input type="text" data-f="label" maxlength="40" value="{{ $row['label'] ?? '' }}"
                                placeholder="Label">
                            @error("items.$i.label")
                                <div class="err">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <select data-f="icon">
                                <option value="">- tanpa ikon -</option>
                                @foreach ($icons as $iconKey => $iconLabel)
                                    <option value="{{ $iconKey }}" @selected(($row['icon'] ?? '') === $iconKey)>{{ $iconLabel }}
                                    </option>
                                @endforeach
                            </select>
                            @error("items.$i.icon")
                                <div class="err">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <select data-f="type">
                                @foreach ($targetTypes as $tKey => $tLabel)
                                    <option value="{{ $tKey }}" @selected($type === $tKey)>{{ $tLabel }}
                                    </option>
                                @endforeach
                            </select>
                            @error("items.$i.type")
                                <div class="err">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <input type="text" data-f="value" maxlength="255" value="{{ $row['value'] ?? '' }}"
                                placeholder="home atau https://...">
                            @error("items.$i.value")
                                <div class="err">{{ $message }}</div>
                            @enderror
                            @error("items.$i.id")
                                <div class="err">{{ $message }}</div>
                            @enderror
                        </div>

                        <label style="font-weight:normal;padding-top:8px">
                            <input type="hidden" data-f="visible" value="0">
                            <input type="checkbox" data-f="visible" value="1" {{ $visible ? 'checked' : '' }}> Tampil
                        </label>

                        <div class="acts">
                            <button type="button" class="btn btn-gray btn-xs" data-act="up" title="Naik">&uarr;</button>
                            <button type="button" class="btn btn-gray btn-xs" data-act="down"
                                title="Turun">&darr;</button>
                            <button type="button" class="btn btn-red btn-xs" data-act="del" title="Hapus">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="button" class="btn btn-gray" id="add-row">+ Tambah Item</button>
        </div>

        <button class="btn" type="submit">Simpan Menu</button>
    </form>

    <div class="card" style="margin-top:16px">
        <h1>JSON Tersimpan</h1>
        <details>
            <summary>Lihat struktur yang akan dibaca Flutter dan Web</summary>
            <pre class="json">{{ json_encode($menu->items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </details>
    </div>

    <template id="row-tpl">
        <div class="nav-row" data-row>
            <span class="idx"></span>
            <input type="hidden" data-f="id" value="">

            <div>
                <select data-f="level">
                    <option value="0" selected>Utama</option>
                    @if ($def['max_depth'] > 1)
                        <option value="1">Sub-menu</option>
                    @endif
                </select>
            </div>

            <div><input type="text" data-f="label" maxlength="40" value="" placeholder="Label"></div>

            <div>
                <select data-f="icon">
                    <option value="">- tanpa ikon -</option>
                    @foreach ($icons as $iconKey => $iconLabel)
                        <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select data-f="type">
                    @foreach ($targetTypes as $tKey => $tLabel)
                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div><input type="text" data-f="value" maxlength="255" value=""
                    placeholder="home atau https://..."></div>

            <label style="font-weight:normal;padding-top:8px">
                <input type="hidden" data-f="visible" value="0">
                <input type="checkbox" data-f="visible" value="1" checked> Tampil
            </label>

            <div class="acts">
                <button type="button" class="btn btn-gray btn-xs" data-act="up" title="Naik">&uarr;</button>
                <button type="button" class="btn btn-gray btn-xs" data-act="down" title="Turun">&darr;</button>
                <button type="button" class="btn btn-red btn-xs" data-act="del" title="Hapus">&times;</button>
            </div>
        </div>
    </template>

    <script>
        (function() {
            var list = document.getElementById('rows');
            var tpl = document.getElementById('row-tpl');
            var form = document.getElementById('nav-form');
            var counter = document.getElementById('count');
            var maxItems = {{ $def['max_items'] }};

            function reindex() {
                var rows = list.querySelectorAll('[data-row]');

                rows.forEach(function(row, i) {
                    row.querySelectorAll('[data-f]').forEach(function(el) {
                        el.name = 'items[' + i + '][' + el.dataset.f + ']';
                    });

                    row.classList.toggle('sub', row.querySelector('select[data-f="level"]').value === '1');
                    row.querySelector('.idx').textContent = i + 1;

                    var type = row.querySelector('select[data-f="type"]').value;
                    var value = row.querySelector('input[data-f="value"]');
                    value.disabled = (type === 'none');
                    if (type === 'none') {
                        value.value = '';
                    }
                });

                counter.textContent = rows.length;
                document.getElementById('add-row').disabled = rows.length >= maxItems;
            }

            document.getElementById('add-row').addEventListener('click', function() {
                list.appendChild(tpl.content.cloneNode(true));
                reindex();
            });

            list.addEventListener('click', function(e) {
                var btn = e.target.closest('[data-act]');
                if (!btn) {
                    return;
                }

                var row = btn.closest('[data-row]');
                var act = btn.dataset.act;

                if (act === 'del') {
                    row.remove();
                }
                if (act === 'up' && row.previousElementSibling) {
                    list.insertBefore(row, row.previousElementSibling);
                }
                if (act === 'down' && row.nextElementSibling) {
                    list.insertBefore(row.nextElementSibling, row);
                }

                reindex();
            });

            list.addEventListener('change', reindex);
            form.addEventListener('submit', reindex);

            reindex();
        })();
    </script>
@endsection
