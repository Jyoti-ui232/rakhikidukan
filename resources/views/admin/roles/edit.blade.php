@extends('layouts.admin')

@section('title', 'Edit '.$role->name)

@section('content')
    <h1 class="h3 fw-bold mb-4">Edit {{ $role->name }}</h1>
    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="rkd-surface p-4">
        @csrf
        @method('PUT')
        @include('admin.roles._form', ['role' => $role])
        <button class="btn btn-rkd-maroon" type="submit">Save role</button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
