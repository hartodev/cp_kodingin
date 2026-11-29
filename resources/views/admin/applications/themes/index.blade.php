@extends('admin.layouts.app')

@section('title', 'Tema - ' . $application->name)

@section('content')
<style>
    .badge-published { background:#d3f9d8; color:#2b8a3e; }
    .badge-draft { background:#fff3bf; color:#e67700; }
    .badge-archived { background:#e9ecef; color:#495057; }
    .badge-default { background:#d0ebff; color:#1971c2; }
</style>

<div class="card" style="margin-bottom:16px">
    <h1>Tema: {{ $application->name }} <code>{{ $application->key }}</code></h1>
    <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
    <a class="btn btn-sm" href="{{ route('admin.applications.themes.create', $application) }}">+ Tambah Tema</a>
</div>

@if (session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Platform</th><th>Key</th><th>Nama</th><th>Versi Terakhir</th><th>Default</th><th style="width:260px">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($themes as $theme)
            @php($v = $theme->currentVersion)
            <tr>
                <td>{{ ucfirst($theme->platform->value) }}</td>
                <td><code>{{ $theme->key }}</code></td>
                <td>{{ $theme->name }}</td>
                <td>
                    v{{ $v?->version_number }}
                    <span class="badge badge-{{ $v?->status->value }}">{{ ucfirst($v?->status->value ?? '-') }}</span>
                </td>
                <td>
                    @if ($theme->is_default)
                        <span class="badge badge-default">Default</span>
                    @endif
                </td>
                <td>
                    <a class="btn btn-sm" href="{{ route('admin.applications.themes.edit', [$application, $theme]) }}">Edit</a>

                    @unless ($theme->is_default)
                        <form class="inline" method="POST" action="{{ route('admin.applications.themes.default', [$application, $theme]) }}">
                            @csrf
                            <button class="btn btn-sm btn-gray" type="submit">Jadikan Default</button>
                        </form>
                        <form class="inline" method="POST" action="{{ route('admin.applications.themes.destroy', [$application, $theme]) }}"
                              onsubmit="return confirm('Hapus tema {{ $theme->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                        </form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="6" style="text-align:center;color:#868e96">Belum ada tema.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
