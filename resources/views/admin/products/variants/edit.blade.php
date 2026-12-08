@extends('layouts.admin')

@section('title', 'Edit variant')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Edit variant</h1>
            <p class="mb-0 text-secondary">{{ $product->name }}</p>
        </div>
        @can('products.delete')
            <form method="POST" action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}" onsubmit="return confirm('Delete this variant?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
            </form>
        @endcan
    </div>
    <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="rkd-surface p-4">
        @csrf
        @method('PUT')
        @include('admin.products.variants._form', ['variant' => $variant])
        <button type="submit" class="btn btn-rkd-maroon mt-4">Save variant</button>
        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-link">Back</a>
    </form>
@endsection
