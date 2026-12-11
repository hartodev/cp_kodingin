@extends('admin.layouts.app')

@section('title', 'Data Source - ' . $application->name)

@section('content')
    <div class="card" style="margin-bottom:16px">
        <h1>Data Source: {{ $application->name }} <code>{{ $application->key }}</code></h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
        <a class="btn btn-sm" href="{{ route('admin.applications.data-sources.create', $application) }}">+ Tambah Data
            Source</a>
        <div class="hint" style="margin-top:8px">
            Data source adalah daftar endpoint yang <strong>diizinkan</strong> dipakai komponen. Endpoint wajib berawalan
            <code>/api/v1/data/</code>. Endpoint-nya sendiri dibuat pada tahap Public API.
        </div>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Nama</th>
                    <th>Metode</th>
                    <th>Endpoint</th>
                    <th>Login</th>
                    <th>Cache</th>
                    <th>Status</th>
                    <th style="width:150px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataSources as $ds)
                    <tr>
                        <td><code>{{ $ds->key }}</code></td>
                        <td>{{ $ds->name }}</td>
                        <td>{{ $ds->method }}</td>
                        <td><code>{{ $ds->endpoint }}</code></td>
                        <td>{{ $ds->requires_auth ? 'Wajib' : 'Publik' }}</td>
                        <td>{{ $ds->cache_ttl ? $ds->cache_ttl . ' dtk' : '-' }}</td>
                        <td><span
                                class="badge badge-{{ $ds->status->value === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($ds->status->value) }}</span>
                        </td>
                        <td>
                            <a class="btn btn-sm"
                                href="{{ route('admin.applications.data-sources.edit', [$application, $ds]) }}">Edit</a>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.data-sources.destroy', [$application, $ds]) }}"
                                onsubmit="return confirm('Hapus data source {{ $ds->key }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:#868e96">Belum ada data source.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
