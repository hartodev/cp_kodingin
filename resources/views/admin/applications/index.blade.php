@extends('admin.layouts.app')

@section('title', 'Aplikasi')

@section('content')
<div class="card">
    <h1>Daftar Aplikasi</h1>

    <div class="toolbar">
        <form method="GET" action="{{ route('admin.applications.index') }}">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau key..." style="width:260px">
            <button class="btn btn-gray" type="submit">Cari</button>
        </form>
        <div>
            <a class="btn btn-gray" href="{{ route('admin.components.index') }}">Katalog Komponen</a>
            <a class="btn" href="{{ route('admin.applications.create') }}">+ Tambah Aplikasi</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th><th>Key</th><th>Nama</th><th>Versi</th><th>Status</th><th style="width:640px">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($applications as $app)
            <tr>
                <td>{{ $app->id }}</td>
                <td><code>{{ $app->key }}</code></td>
                <td>{{ $app->name }}</td>
                <td>{{ $app->app_version }}</td>
                <td>
                    <span class="badge badge-{{ $app->status->value }}">{{ ucfirst($app->status->value) }}</span>
                </td>
                <td>
                    <a class="btn btn-sm" href="{{ route('admin.applications.assets.index', $app) }}">Asset</a>
                    <a class="btn btn-sm" href="{{ route('admin.applications.themes.index', $app) }}">Tema</a>
                    <a class="btn btn-sm" href="{{ route('admin.applications.navigation.index', $app) }}">Navigasi</a>
                    <a class="btn btn-sm" href="{{ route('admin.applications.data-sources.index', $app) }}">Data Source</a>
                    <a class="btn btn-sm" href="{{ route('admin.applications.templates.index', $app) }}">Template</a>
                    <a class="btn btn-sm" href="{{ route('admin.applications.layouts.index', $app) }}">Layout</a>
                    <a class="btn btn-sm" href="{{ route('admin.applications.brand-sync.show', $app) }}" title="Salin nama, logo, dan warna dari Pengaturan">Sinkron Brand</a>
                    <a href="{{ route('admin.applications.publications.index', $app) }}" class="btn btn-sm">Publikasi</a>
                                <a class="btn btn-sm" href="{{ route('admin.applications.edit', $app) }}">Edit</a>
                    <form class="inline" method="POST" action="{{ route('admin.applications.destroy', $app) }}"
                          onsubmit="return confirm('Hapus aplikasi {{ $app->name }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" style="text-align:center;color:#868e96">Belum ada aplikasi.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div style="margin-top:16px">
        {{ $applications->links('pagination::simple-default') }}
    </div>
</div>
@endsection