@extends('layouts.admin')

@section('title', 'Attributes')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Attributes</h1>
            <p class="mb-0 text-secondary">Reusable option definitions for product variants.</p>
        </div>
        @can('products.create')
            <a href="{{ route('admin.attributes.create') }}" class="btn btn-rkd-maroon">Add attribute</a>
        @endcan
    </div>
    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Values</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attributes as $attribute)
                        <tr>
                            <td class="fw-semibold">{{ $attribute->name }}</td>
                            <td>{{ $attribute->slug }}</td>
                            <td>{{ $attribute->values_count }}</td>
                            <td>{{ $attribute->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="text-end">
                                @can('products.update')
                                    <a href="{{ route('admin.attributes.edit', $attribute) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No attributes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $attributes->links() }}</div>
    </div>
@endsection
