@extends('admin.layouts.app')

@section('title', 'Pratinjau - ' . $template->name)

@section('content')
    <style>
        .wf {
            border: 1px dashed #adb5bd;
            border-radius: 6px;
            padding: 6px;
            background: rgba(31, 56, 100, .04);
            min-width: 0;
        }

        .wf-hidden {
            opacity: .35;
        }

        .wf-tag {
            font-size: 11px;
            color: #495057;
            margin-bottom: 4px;
            word-break: break-word;
        }

        .wf-tag span {
            color: #868e96;
            margin-left: 4px;
        }

        .wf-tag .wf-sum {
            color: #1971c2;
        }

        .frame {
            background: #fff;
            border: 2px solid #343a40;
            border-radius: 14px;
            padding: 10px;
            margin: 0 auto;
            overflow: auto;
        }

        .stage {
            background: #e9ecef;
            padding: 16px;
            border-radius: 10px;
        }

        .badge-published {
            background: #d3f9d8;
            color: #2b8a3e;
        }

        .badge-draft {
            background: #fff3bf;
            color: #e67700;
        }
    </style>

    <div class="card" style="margin-bottom:16px">
        <h1>Pratinjau: {{ $template->name }} <code>{{ $template->key }}</code>
            <span class="badge badge-{{ $version->status->value }}">v{{ $version->version_number }}
                {{ ucfirst($version->status->value) }}</span>
        </h1>
        <a class="btn btn-gray btn-sm" href="{{ route('admin.applications.templates.index', $application) }}">&larr; Kembali
            ke daftar template</a>
        <div class="hint" style="margin-top:8px">
            Ini <strong>pratinjau kerangka</strong> (wireframe) untuk memeriksa susunan dan perilaku responsif. Tampilan
            visual sebenarnya
            dirender oleh Flutter dan Web.
        </div>

        <form class="toolbar" method="GET"
            action="{{ route('admin.applications.templates.preview', ['application' => $application, 'template' => $template]) }}"
            style="margin-top:12px">
            <input type="hidden" name="bp" value="{{ $bp }}">
            <div>
                <select name="version" style="width:auto" onchange="this.form.submit()">
                    @foreach ($versions as $v)
                        <option value="{{ $v->id }}" @selected($v->id === $version->id)>v{{ $v->version_number }}
                            ({{ $v->status->value }})
                        </option>
                    @endforeach
                </select>
                <select name="page" style="width:auto" onchange="this.form.submit()">
                    @foreach ($pageKeys as $key)
                        <option value="{{ $key }}" @selected($key === $page)>Halaman: {{ $key }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                @foreach ($breakpoints as $key => $def)
                    <a class="btn btn-sm {{ $key === $bp ? '' : 'btn-gray' }}"
                        href="{{ route('admin.applications.templates.preview', ['application' => $application, 'template' => $template, 'version' => $version->id, 'page' => $page, 'bp' => $key]) }}">{{ $def['label'] }}</a>
                @endforeach
            </div>
        </form>

        <div class="hint">
            Komponen dipakai:
            @forelse ($version->supported_components ?? [] as $component)
                <code>{{ $component }}</code>
            @empty
                -
            @endforelse
        </div>
    </div>

    <div class="stage">
        <div class="frame" style="width:{{ $breakpoints[$bp]['width'] }}px;max-width:100%">
            @include('admin.applications.templates._node', ['node' => $root, 'bp' => $bp])
        </div>
    </div>
@endsection
