@extends('layouts.admin')

@section('title', 'Add product')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add product</h1>
    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="rkd-surface p-4">
        @csrf
        @include('admin.products._form')
        <button type="submit" class="btn btn-rkd-maroon mt-4">Create product</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
