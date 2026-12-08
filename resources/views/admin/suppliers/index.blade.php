@extends('layouts.admin')

@section('title', 'Suppliers')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Suppliers</h1>
            <p class="mb-0 text-secondary">Vendor master for purchase orders and history.</p>
        </div>
        @can('suppliers.create')
            <a href="{{ route('admin.suppliers.create') }}" class="btn btn-rkd-maroon">Add supplier</a>
        @endcan
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Name, code, email">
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
                        <th>Name</th>
                        <th>Code</th>
                        <th>Contact</th>
                        <th>POs</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="fw-semibold">{{ $supplier->name }}</td>
                            <td>{{ $supplier->code ?: '—' }}</td>
                            <td>
                                {{ $supplier->contact_name ?: '—' }}
                                <div class="small text-secondary">{{ $supplier->email ?: $supplier->phone }}</div>
                            </td>
                            <td>{{ $supplier->purchases_count }}</td>
                            <td><span class="badge {{ $supplier->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.suppliers.show', $supplier) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No suppliers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $suppliers->links() }}</div>
    </div>
@endsection
