@extends('layouts.admin')

@section('title', 'Customers')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Customers</h1>
            <p class="mb-0 text-secondary">Store accounts, orders, and review history.</p>
        </div>
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Name, email, or phone">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Any</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="blocked" @selected(request('status') === 'blocked')>Blocked</option>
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
                        <th>Customer</th>
                        <th>Status</th>
                        <th class="text-end">Orders</th>
                        <th class="text-end">Reviews</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $customer->name }}</div>
                                <div class="small text-secondary">{{ $customer->email }}@if($customer->phone) · {{ $customer->phone }}@endif</div>
                            </td>
                            <td><span class="badge {{ $customer->isActive() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $customer->status }}</span></td>
                            <td class="text-end">{{ $customer->orders_count }}</td>
                            <td class="text-end">{{ $customer->reviews_count }}</td>
                            <td class="text-end"><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No customers match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $customers->links() }}</div>
    </div>
@endsection
