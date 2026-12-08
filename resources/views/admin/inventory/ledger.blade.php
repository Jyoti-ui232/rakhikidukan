@extends('layouts.admin')

@section('title', 'Stock ledger')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Stock ledger</h1>
            <p class="mb-0 text-secondary">Immutable movement history with reasons and references.</p>
        </div>
        <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary btn-sm">Back to inventory</a>
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="type" class="form-label">Type</label>
                <select id="type" name="type" class="form-select">
                    <option value="">All</option>
                    @foreach (['in','out','adjustment','transfer_in','transfer_out','purchase','sale','reserve','release','cancel'] as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="warehouse_id" class="form-label">Warehouse</label>
                <select id="warehouse_id" name="warehouse_id" class="form-select">
                    <option value="">All</option>
                    @foreach ($warehouses as $row)
                        <option value="{{ $row->id }}" @selected((string) request('warehouse_id') === (string) $row->id)>{{ $row->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="product_id" class="form-label">Product ID</label>
                <input id="product_id" name="product_id" type="number" value="{{ request('product_id') }}" class="form-control">
            </div>
            <div class="col-md-3"><button class="btn btn-rkd-maroon w-100" type="submit">Filter</button></div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Type</th>
                        <th>Product / SKU</th>
                        <th>Change</th>
                        <th>On hand after</th>
                        <th>Reserved after</th>
                        <th>Reason</th>
                        <th>Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="small">{{ $entry->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                            <td><span class="badge text-bg-secondary">{{ $entry->type }}</span></td>
                            <td>
                                {{ $entry->product?->name }}
                                <div class="small text-secondary">{{ $entry->variant?->sku ?: $entry->product?->sku }}</div>
                            </td>
                            <td>{{ $entry->qty_change > 0 ? '+'.$entry->qty_change : $entry->qty_change }}</td>
                            <td>{{ $entry->qty_after }}</td>
                            <td>{{ $entry->qty_reserved_after }}</td>
                            <td>{{ $entry->reason ?: '—' }}</td>
                            <td>{{ $entry->admin?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-secondary">No ledger entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $entries->links() }}</div>
    </div>
@endsection
