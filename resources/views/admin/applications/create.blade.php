@extends('admin.layouts.app')

@section('title', 'Tambah Aplikasi')

@section('content')
    <div class="card">
        <h1>Tambah Aplikasi</h1>
        <form method="POST" action="{{ route('admin.applications.store') }}">
            @csrf
            @include('admin.applications._form')
        </form>
    </div>
@endsection
