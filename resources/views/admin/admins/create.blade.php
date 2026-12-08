@extends('layouts.admin')

@section('title', 'Add admin')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add admin</h1>

    <form method="POST" action="{{ route('admin.admins.store') }}" class="rkd-surface p-4">
        @csrf
        @include('admin.admins._form', ['adminUser' => null])
        <button type="submit" class="btn btn-rkd-maroon">Create admin</button>
        <a href="{{ route('admin.admins.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
