@extends('admin.layouts.app')

@section('title', 'Navigasi - ' . $application->name)

@section('content')
    <div class="card" style="margin-bottom:16px">
        <h1>Navigasi: {{ $application->name }} <code>{{ $application->key }}</code></h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
        <a class="btn btn-sm" href="{{ route('admin.applications.navigation.create', $application) }}">+ Tambah Menu</a>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Jenis</th>
                    <th>Platform</th>
                    <th>Nama</th>
                    <th>Item Utama</th>
                    <th>Total Item</th>
                    <th>Status</th>
                    <th style="width:160px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td>{{ $defs[$menu->key]['label'] ?? $menu->key }} <code>{{ $menu->key }}</code></td>
                        <td>{{ ucfirst($menu->platform->value) }}</td>
                        <td>{{ $menu->name }}</td>
                        <td>{{ count($menu->items ?? []) }}</td>
                        <td>{{ $service->countItems($menu->items ?? []) }}</td>
                        <td><span class="badge badge-{{ $menu->status->value }}">{{ ucfirst($menu->status->value) }}</span>
                        </td>
                        <td>
                            <a class="btn btn-sm"
                                href="{{ route('admin.applications.navigation.edit', [$application, $menu]) }}">Edit</a>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.navigation.destroy', [$application, $menu]) }}"
                                onsubmit="return confirm('Hapus menu {{ $menu->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#868e96">Belum ada menu navigasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
