@extends('admin.layouts.app')

@section('title', 'Katalog Komponen')

@section('content')
    <div class="card" style="margin-bottom:16px">
        <h1>Katalog Komponen</h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
        <div class="hint" style="margin-top:8px">
            Halaman ini hanya untuk melihat. Definisi komponen ada di kode (<code>ComponentCatalog.php</code>) dan disalin
            ke database
            lewat <code>php artisan db:seed --class=ComponentDefinitionSeeder</code>.
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" action="{{ route('admin.components.index') }}">
            <div>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau key..."
                    style="width:220px">
                <select name="category" style="width:auto">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="platform" style="width:auto">
                    <option value="">Semua platform</option>
                    <option value="mobile" @selected($platform === 'mobile')>Mobile</option>
                    <option value="web" @selected($platform === 'web')>Web</option>
                </select>
                <button class="btn btn-gray" type="submit">Saring</button>
            </div>
            <div style="color:#868e96;padding-top:8px">{{ $components->count() }} komponen</div>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Platform</th>
                    <th>Container</th>
                    <th>Skema</th>
                    <th>Status</th>
                    <th style="width:80px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($components as $c)
                    <tr>
                        <td><code>{{ $c->key }}</code></td>
                        <td>{{ $c->name }}</td>
                        <td>{{ $categories[$c->category] ?? $c->category }}</td>
                        <td>
                            @foreach ($c->platforms as $p)
                                <span class="badge badge-active">{{ ucfirst($p) }}</span>
                            @endforeach
                        </td>
                        <td>{{ $c->is_container ? 'Ya' : '-' }}</td>
                        <td>v{{ $c->schema_version }}</td>
                        <td><span
                                class="badge badge-{{ $c->status->value === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($c->status->value) }}</span>
                        </td>
                        <td><a class="btn btn-sm" href="{{ route('admin.components.show', $c->key) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:#868e96">
                            Tidak ada komponen. Jika katalog kosong, jalankan seeder komponen.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
