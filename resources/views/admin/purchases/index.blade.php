@extends('layouts.admin')

@section('title', 'Purchases')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Purchase orders</h1>
            <p class="mb-0 text-secondary">Valuation (default warehouse): {{ $valuation['units'] }} units · {{ $valuation['value'] }}</p>
        </div>
        <div class="d-flex gap-2">
            @can('purchases.view')
                <a href="{{ route('admin.purchases.reports') }}" class="btn btn-outline-secondary btn-sm">Reports</a>
            @endcan
            @can('purchases.create')
                <a href="{{ route('admin.purchases.create') }}" class="btn btn-rkd-maroon btn-sm">New PO</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="PO number or supplier">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    @foreach (['draft','ordered','partial','received','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="supplier_id" class="form-label">Supplier</label>
                <select id="supplier_id" name="supplier_id" class="form-select">
                    <option value="">All</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Filter</button></div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>PO</th>
                        <th>Supplier</th>
                        <th>Warehouse</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="fw-semibold">{{ $purchase->po_number }}</td>
                            <td>{{ $purchase->supplier?->name }}</td>
                            <td>{{ $purchase->warehouse?->name }}</td>
                            <td><span class="badge text-bg-secondary">{{ $purchase->status }}</span></td>
                            <td>{{ number_format((float) $purchase->grand_total, 2) }} {{ $purchase->currency_code }}</td>
                            <td class="text-end"><a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-sm btn-outline-secondary">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No purchase orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $purchases->links() }}</div>
    </div>
@endsection
