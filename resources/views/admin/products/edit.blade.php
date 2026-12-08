@extends('layouts.admin')

@section('title', 'Edit product')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Edit product</h1>
            <p class="mb-0 text-secondary">{{ $product->name }}</p>
        </div>
        <div class="d-flex gap-2">
            @can('products.create')
                <a href="{{ route('admin.products.variants.create', $product) }}" class="btn btn-rkd-orange btn-sm">Add variant</a>
            @endcan
            @can('products.delete')
                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                </form>
            @endcan
        </div>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="rkd-surface p-4 mb-4">
        @csrf
        @method('PUT')
        @include('admin.products._form', ['product' => $product])
        <button type="submit" class="btn btn-rkd-maroon mt-4">Save product</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-link">Back to list</a>
    </form>

    <div class="rkd-surface p-4">
        <h2 class="h5 fw-bold">Variants</h2>
        @if ($product->variants->isEmpty())
            <p class="mb-0 text-secondary">No variants yet. Attributes can be managed under Attributes, then attached here.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>SKU</th>
                            <th>Options</th>
                            <th>Default</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($product->variants as $variant)
                            <tr>
                                <td>{{ $variant->name }}</td>
                                <td>{{ $variant->sku ?: '—' }}</td>
                                <td class="small">
                                    @forelse (($variant?->options ?? []) as $key => $value)
                                        <span class="badge text-bg-light">{{ $key }}: {{ $value }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td>{{ $variant->is_default ? 'Yes' : 'No' }}</td>
                                <td>{{ $variant->is_active ? 'Active' : 'Inactive' }}</td>
                                <td class="text-end">
                                    @can('products.update')
                                        <a href="{{ route('admin.products.variants.edit', [$product, $variant]) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
