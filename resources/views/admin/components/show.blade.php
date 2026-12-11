@extends('admin.layouts.app')

@section('title', 'Komponen - ' . $component->name)

@section('content')
    <style>
        pre.json {
            background: #f1f3f5;
            padding: 12px;
            border-radius: 8px;
            overflow: auto;
            font-size: 12px;
            max-height: 320px;
        }

        .path {
            font-family: monospace;
        }
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>{{ $component->name }} <code>{{ $component->key }}</code></h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.components.index') }}">&larr; Kembali ke katalog</a>

        <table style="margin-top:12px">
            <tbody>
                <tr>
                    <th style="width:200px">Deskripsi</th>
                    <td>{{ $component->description ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Kategori</th>
                    <td>{{ $categories[$component->category] ?? $component->category }}</td>
                </tr>
                <tr>
                    <th>Platform</th>
                    <td>
                        @foreach ($component->platforms as $p)
                            <span class="badge badge-active">{{ ucfirst($p) }}</span>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <th>Container</th>
                    <td>{{ $component->is_container ? 'Ya, dapat memuat komponen lain' : 'Tidak' }}</td>
                </tr>
                <tr>
                    <th>Versi skema</th>
                    <td>v{{ $component->schema_version }}</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>{{ ucfirst($component->status->value) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card" style="margin-bottom:16px">
        <h1>Properti</h1>
        <div class="hint" style="margin-bottom:10px">
            Properti di luar daftar ini ditolak. Pengaturan gaya umum (lebar, padding, background, responsif, dan
            sebagainya)
            berada di node layout, bukan di sini.
        </div>

        <table>
            <thead>
                <tr>
                    <th>Properti</th>
                    <th>Tipe</th>
                    <th>Wajib</th>
                    <th>Batasan</th>
                    <th>Default</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="path">{{ $row['path'] }}</td>
                        <td>{{ $row['type'] }}</td>
                        <td>{{ $row['required'] ? 'Ya' : '-' }}</td>
                        <td>{{ $row['rules'] }}</td>
                        <td class="path">{{ $row['default'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:#868e96">Komponen ini tidak memiliki properti.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if (count($requiredIf) > 0)
            <div class="hint" style="margin-top:10px">
                Aturan bersyarat:
                @foreach ($requiredIf as $rule)
                    <div>
                        <code>{{ $rule['field'] }}</code> wajib diisi jika
                        @foreach ($rule['when'] as $k => $v)
                            <code>{{ $k }} = {{ $v }}</code>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card">
        <h1>Konfigurasi Default (JSON)</h1>
        <pre class="json">{{ json_encode($component->default_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
@endsection
