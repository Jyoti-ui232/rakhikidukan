@extends('layouts.admin')

@section('title', 'New role')

@section('content')
    <h1 class="h3 fw-bold mb-4">New role</h1>
    <form method="POST" action="{{ route('admin.roles.store') }}" class="rkd-surface p-4">
        @csrf
        @include('admin.roles._form')
        <button class="btn btn-rkd-maroon" type="submit">Create role</button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
