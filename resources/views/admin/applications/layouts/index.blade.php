@extends('admin.layouts.app')

@section('title', 'Layout - ' . $application->name)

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
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>Layout: {{ $application->name }} <code>{{ $application->key }}</code></h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
        <a class="btn btn-sm" href="{{ route('admin.applications.layouts.create', $application) }}">+ Tambah Layout</a>
        <div class="hint" style="margin-top:8px">
            Layout menimpa halaman bawaan template yang memiliki <code>page_key</code> yang sama. Pada platform yang sama,
            satu page key hanya boleh punya satu layout.
        </div>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Platform</th>
                    <th>Page Key</th>
                    <th>Nama</th>
                    <th>Versi Terakhir</th>
                    <th>Status</th>
                    <th style="width:420px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($layouts as $l)
                    @php($v = $l->currentVersion)
                    <tr>
                        <td>{{ ucfirst($l->platform->value) }}</td>
                        <td><code>{{ $l->page_key }}</code></td>
                        <td>{{ $l->name }}</td>
                        <td>
                            v{{ $v?->version_number }}
                            <span
                                class="badge badge-{{ $v?->status->value }}">{{ ucfirst($v?->status->value ?? '-') }}</span>
                        </td>
                        <td><span
                                class="badge badge-{{ $l->status->value === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($l->status->value) }}</span>
                        </td>
                        <td>
                            <a class="btn btn-sm"
                                href="{{ route('admin.applications.layouts.builder', [$application, $l]) }}">Builder</a>
                            <a class="btn btn-sm btn-gray"
                                href="{{ route('admin.applications.layouts.preview', ['application' => $application, 'layout' => $l]) }}">Pratinjau</a>
                            <a class="btn btn-sm btn-gray"
                                href="{{ route('admin.applications.layouts.duplicate', [$application, $l]) }}">Duplikat</a>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.layouts.toggle', [$application, $l]) }}">
                                @csrf
                                <button class="btn btn-sm btn-gray"
                                    type="submit">{{ $l->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.layouts.destroy', [$application, $l]) }}"
                                onsubmit="return confirm('Hapus layout {{ $l->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:#868e96">Belum ada layout. Klik "+ Tambah Layout".
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
