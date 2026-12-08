@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Products</h1>
            <p class="mb-0 text-secondary">Catalogue, SKUs, images, SEO, and country pricing.</p>
        </div>
        @can('products.create')
            <a href="{{ route('admin.products.create') }}" class="btn btn-rkd-maroon">Add product</a>
        @endcan
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Name or SKU">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-rkd-maroon w-100" type="submit">Filter</button></div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Categories</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td class="fw-semibold">{{ $product->name }}</td>
                            <td>{{ $product->sku ?: '—' }}</td>
                            <td>{{ $product->categories->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>{{ $product->stock_qty === null ? '∞' : $product->stock_qty }}</td>
                            <td><span class="badge {{ $product->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                @can('products.update')
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No products yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $products->links() }}</div>
    </div>
@endsection
