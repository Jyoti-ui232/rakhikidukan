@extends('layouts.admin')

@section('title', 'Add variant')

@section('content')
    <h1 class="h3 fw-bold mb-1">Add variant</h1>
    <p class="mb-4 text-secondary">{{ $product->name }}</p>
    <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="rkd-surface p-4">
        @csrf
        @include('admin.products.variants._form', ['variant' => null])
        <button type="submit" class="btn btn-rkd-maroon mt-4">Create variant</button>
        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
