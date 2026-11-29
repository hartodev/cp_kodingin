@extends('admin.layouts.app')

@section('title', 'Asset - ' . $application->name)

@section('content')
    <style>
        .thumb {
            max-height: 48px;
            max-width: 120px;
            background: #f1f3f5;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 800px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }

        .section {
            margin-bottom: 16px;
        }

        .alert-info {
            background: #e7f5ff;
            color: #1971c2;
        }
    </style>

    <div class="card section">
        <h1>Asset &amp; Branding: {{ $application->name }} <code>{{ $application->key }}</code></h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if (session('info'))
        <div class="alert alert-info">{{ session('info') }}</div>
    @endif

    <div class="grid-2 section">
        {{-- ===== UPLOAD ===== --}}
        <div class="card">
            <h1>Unggah Asset</h1>
            <form method="POST" action="{{ route('admin.applications.assets.store', $application) }}"
                enctype="multipart/form-data">
                @csrf
                <div class="form-row">
                    <label for="type">Jenis Asset</label>
                    <select id="type" name="type">
                        @foreach ($types as $key => $def)
                            <option value="{{ $key }}" @selected(old('type') === $key)>
                                {{ $def['label'] }} ({{ strtoupper(implode(', ', $def['mimes'])) }}, maks.
                                {{ $def['max_kb'] / 1024 }} MB)
                            </option>
                        @endforeach
                    </select>
                    @error('type')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="file">File</label>
                    <input type="file" id="file" name="file">
                    @error('file')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <button class="btn" type="submit">Unggah</button>
            </form>
        </div>

        {{-- ===== PASANG KE SLOT ===== --}}
        <div class="card">
            <h1>Pasang ke Slot Branding</h1>
            <form method="POST" action="{{ route('admin.applications.branding.store', $application) }}">
                @csrf
                <div class="form-row">
                    <label for="slot">Slot</label>
                    <select id="slot" name="slot">
                        @foreach ($slots as $key => $def)
                            <option value="{{ $key }}" @selected(old('slot') === $key)>{{ $def['label'] }}</option>
                        @endforeach
                    </select>
                    @error('slot')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="platform">Platform</label>
                    <select id="platform" name="platform">
                        <option value="mobile" @selected(old('platform') === 'mobile')>Mobile</option>
                        <option value="web" @selected(old('platform') === 'web')>Web</option>
                    </select>
                    <div class="hint">Diabaikan untuk slot Ikon Aplikasi.</div>
                    @error('platform')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="asset_id">Asset</label>
                    <select id="asset_id" name="asset_id">
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->id }}" @selected((string) old('asset_id') === (string) $asset->id)>
                                [{{ $types[$asset->type]['label'] ?? $asset->type }}] {{ $asset->original_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('asset_id')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <label for="sort_order">Urutan (khusus Gambar Pendukung, 0-9)</label>
                    <input type="text" id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}">
                    @error('sort_order')
                        <div class="err">{{ $message }}</div>
                    @enderror
                </div>

                <button class="btn" type="submit" {{ $assets->isEmpty() ? 'disabled' : '' }}>Pasang</button>
            </form>
        </div>
    </div>

    {{-- ===== BRANDING AKTIF ===== --}}
    <div class="card section">
        <h1>Branding Terpasang</h1>
        <table>
            <thead>
                <tr>
                    <th>Slot</th>
                    <th>Platform</th>
                    <th>Urutan</th>
                    <th>Gambar</th>
                    <th>File</th>
                    <th style="width:90px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if ($application->icon)
                    <tr>
                        <td>Ikon Aplikasi</td>
                        <td>-</td>
                        <td>-</td>
                        <td><img class="thumb" src="{{ $application->icon->url }}" alt=""></td>
                        <td>{{ $application->icon->original_name }}</td>
                        <td>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.icon.destroy', $application) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Lepas</button>
                            </form>
                        </td>
                    </tr>
                @endif

                @foreach ($brandings as $b)
                    <tr>
                        <td>{{ $slots[$b->slot]['label'] ?? $b->slot }}</td>
                        <td>{{ ucfirst($b->platform->value) }}</td>
                        <td>{{ $b->sort_order }}</td>
                        <td><img class="thumb" src="{{ $b->asset->url }}" alt=""></td>
                        <td>{{ $b->asset->original_name }}</td>
                        <td>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.branding.destroy', [$application, $b]) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Lepas</button>
                            </form>
                        </td>
                    </tr>
                @endforeach

                @if (!$application->icon && $brandings->isEmpty())
                    <tr>
                        <td colspan="6" style="text-align:center;color:#868e96">Belum ada branding yang dipasang.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    {{-- ===== SEMUA ASSET ===== --}}
    <div class="card">
        <h1>Semua Asset ({{ $assets->count() }})</h1>
        <table>
            <thead>
                <tr>
                    <th>Gambar</th>
                    <th>Jenis</th>
                    <th>Nama File</th>
                    <th>Ukuran</th>
                    <th>Dimensi</th>
                    <th>Diunggah</th>
                    <th style="width:90px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($assets as $asset)
                    <tr>
                        <td><img class="thumb" src="{{ $asset->url }}" alt=""></td>
                        <td>{{ $types[$asset->type]['label'] ?? $asset->type }}</td>
                        <td>{{ $asset->original_name }}</td>
                        <td>{{ number_format($asset->size_bytes / 1024, 1) }} KB</td>
                        <td>{{ $asset->width && $asset->height ? $asset->width . ' x ' . $asset->height : '-' }}</td>
                        <td>{{ $asset->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.assets.destroy', [$application, $asset]) }}"
                                onsubmit="return confirm('Hapus asset ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#868e96">Belum ada asset.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
