@extends('layouts.admin')

@section('title', 'Add category')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add category</h1>
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="rkd-surface p-4">
        @csrf
        @include('admin.categories._form', ['category' => null])
        <button type="submit" class="btn btn-rkd-maroon mt-4">Create category</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
