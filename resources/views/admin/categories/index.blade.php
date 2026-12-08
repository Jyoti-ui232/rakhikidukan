@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Categories</h1>
            <p class="mb-0 text-secondary">Catalogue groups, including occasions and festivals.</p>
        </div>
        @can('categories.create')
            <a href="{{ route('admin.categories.create') }}" class="btn btn-rkd-maroon">Add category</a>
        @endcan
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label for="group" class="form-label">Group</label>
                <select id="group" name="group" class="form-select">
                    <option value="">All</option>
                    <option value="general" @selected(request('group') === 'general')>General catalogue</option>
                    @foreach (\App\Models\Category::GROUPS as $key => $label)
                        <option value="{{ $key }}" @selected(request('group') === $key)>{{ $label }}</option>
                    @endforeach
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
                        <th>Name</th>
                        <th>Group</th>
                        <th>Parent</th>
                        <th>Status</th>
                        <th>Sort</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td>{{ \App\Models\Category::GROUPS[$category->group_key] ?? ($category->group_key ?: 'General') }}</td>
                            <td>{{ $category->parent?->name ?: '—' }}</td>
                            <td><span class="badge {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>{{ $category->sort_order }}</td>
                            <td class="text-end">
                                @can('categories.update')
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $categories->links() }}</div>
    </div>
@endsection
