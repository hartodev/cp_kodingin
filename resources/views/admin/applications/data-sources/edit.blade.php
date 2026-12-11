@extends('admin.layouts.app')

@section('title', 'Edit Data Source')

@section('content')
    <div class="card">
        <h1>Edit Data Source: <code>{{ $dataSource->key }}</code></h1>
        <form method="POST" action="{{ route('admin.applications.data-sources.update', [$application, $dataSource]) }}">
            @csrf
            @method('PUT')
            @include('admin.applications.data-sources._form')
        </form>
    </div>
@endsection
