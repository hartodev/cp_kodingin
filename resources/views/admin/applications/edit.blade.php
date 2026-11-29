@extends('admin.layouts.app')

@section('title', 'Edit Aplikasi')

@section('content')
    <div class="card">
        <h1>Edit Aplikasi: {{ $application->name }}</h1>
        <form method="POST" action="{{ route('admin.applications.update', $application) }}">
            @csrf
            @method('PUT')
            @include('admin.applications._form')
        </form>
    </div>
@endsection
