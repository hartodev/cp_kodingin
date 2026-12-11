@extends('admin.layouts.app')

@section('title', 'Template - ' . $application->name)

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

        .badge-inuse {
            background: #d0ebff;
            color: #1971c2;
        }
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>Template: {{ $application->name }} <code>{{ $application->key }}</code></h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.index') }}">&larr; Kembali ke daftar aplikasi</a>
        <a class="btn btn-sm" href="{{ route('admin.applications.templates.create', $application) }}">+ Template Kosong</a>

        <table style="margin-top:12px">
            <tbody>
                @foreach (['mobile' => 'Mobile', 'web' => 'Web'] as $platform => $label)
                    <tr>
                        <th style="width:200px">Template aktif {{ $label }}</th>
                        <td>
                            @if (!empty($active[$platform]))
                                <strong>{{ $active[$platform]->name }}</strong> <code>{{ $active[$platform]->key }}</code>
                                @if ($active[$platform]->is_system)
                                    <span class="badge badge-inactive">Sistem</span>
                                @endif
                            @else
                                <span style="color:#868e96">belum dipilih</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div class="card" style="margin-bottom:16px">
        <h1>Template Aplikasi</h1>
        <table>
            <thead>
                <tr>
                    <th>Platform</th>
                    <th>Key</th>
                    <th>Nama</th>
                    <th>Versi Terakhir</th>
                    <th>Status</th>
                    <th>Dipakai</th>
                    <th style="width:430px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($own as $t)
                    @php($v = $t->currentVersion)
                    @php($inUse = in_array($t->id, $usedIds, true))
                    <tr>
                        <td>{{ ucfirst($t->platform->value) }}</td>
                        <td><code>{{ $t->key }}</code></td>
                        <td>{{ $t->name }}</td>
                        <td>
                            v{{ $v?->version_number }}
                            <span
                                class="badge badge-{{ $v?->status->value }}">{{ ucfirst($v?->status->value ?? '-') }}</span>
                        </td>
                        <td><span
                                class="badge badge-{{ $t->status->value === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($t->status->value) }}</span>
                        </td>
                        <td>
                            @if ($inUse)
                                <span class="badge badge-inuse">Dipakai</span>
                            @endif
                        </td>
                        <td>
                            <a class="btn btn-sm"
                                href="{{ route('admin.applications.templates.edit', [$application, $t]) }}">Edit</a>
                            <a class="btn btn-sm btn-gray"
                                href="{{ route('admin.applications.templates.preview', ['application' => $application, 'template' => $t]) }}">Pratinjau</a>
                            <a class="btn btn-sm btn-gray"
                                href="{{ route('admin.applications.templates.duplicate', ['application' => $application, 'template' => $t]) }}">Duplikat</a>

                            @unless ($inUse)
                                <form class="inline" method="POST"
                                    action="{{ route('admin.applications.templates.use', ['application' => $application, 'template' => $t]) }}">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">Pakai</button>
                                </form>
                            @endunless

                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.templates.toggle', [$application, $t]) }}">
                                @csrf
                                <button class="btn btn-sm btn-gray"
                                    type="submit">{{ $t->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>

                            <form class="inline" method="POST"
                                action="{{ route('admin.applications.templates.destroy', [$application, $t]) }}"
                                onsubmit="return confirm('Hapus template {{ $t->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-red" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#868e96">Belum ada template milik aplikasi ini.
                            Duplikat dari template sistem di bawah, atau buat template kosong.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h1>Template Sistem</h1>
        <div class="hint" style="margin-bottom:10px">Hanya baca. Untuk mengubah, duplikat menjadi template milik aplikasi
            ini.</div>
        <table>
            <thead>
                <tr>
                    <th>Platform</th>
                    <th>Key</th>
                    <th>Nama</th>
                    <th>Deskripsi</th>
                    <th>Dipakai</th>
                    <th style="width:260px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($system as $t)
                    @php($inUse = in_array($t->id, $usedIds, true))
                    <tr>
                        <td>{{ ucfirst($t->platform->value) }}</td>
                        <td><code>{{ $t->key }}</code></td>
                        <td>{{ $t->name }}</td>
                        <td>{{ $t->description }}</td>
                        <td>
                            @if ($inUse)
                                <span class="badge badge-inuse">Dipakai</span>
                            @endif
                        </td>
                        <td>
                            <a class="btn btn-sm btn-gray"
                                href="{{ route('admin.applications.templates.preview', ['application' => $application, 'template' => $t]) }}">Pratinjau</a>
                            <a class="btn btn-sm"
                                href="{{ route('admin.applications.templates.duplicate', ['application' => $application, 'template' => $t]) }}">Duplikat</a>
                            @unless ($inUse)
                                <form class="inline" method="POST"
                                    action="{{ route('admin.applications.templates.use', ['application' => $application, 'template' => $t]) }}">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">Pakai</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:#868e96">
                            Belum ada template sistem. Jalankan <code>php artisan db:seed
                                --class=SystemTemplateSeeder</code>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
