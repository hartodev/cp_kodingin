@extends('admin.layouts.app')

@section('title', 'Tambah Data Source')

@section('content')
    <div class="card">
        <h1>Tambah Data Source: {{ $application->name }}</h1>
        <form method="POST" action="{{ route('admin.applications.data-sources.store', $application) }}">
            @csrf
            @include('admin.applications.data-sources._form')
        </form>
    </div>
@endsection
