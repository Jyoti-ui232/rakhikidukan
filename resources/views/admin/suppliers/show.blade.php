@extends('layouts.admin')

@section('title', $supplier->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $supplier->name }}</h1>
            <p class="mb-0 text-secondary">{{ $supplier->code ?: 'No code' }} · {{ $supplier->city ?: '—' }} {{ $supplier->country_iso2 }}</p>
        </div>
        <div class="d-flex gap-2">
            @can('suppliers.update')
                <a href="{{ route('admin.suppliers.edit', $supplier) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
            @endcan
            @can('purchases.create')
                <a href="{{ route('admin.purchases.create', ['supplier_id' => $supplier->id]) }}" class="btn btn-rkd-maroon btn-sm">New PO</a>
            @endcan
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="rkd-surface p-3">
                <h2 class="h6 fw-bold">Contact</h2>
                <p class="mb-1">{{ $supplier->contact_name ?: '—' }}</p>
                <p class="mb-1">{{ $supplier->email ?: '—' }}</p>
                <p class="mb-0">{{ $supplier->phone ?: '—' }}</p>
                @if ($supplier->notes)
                    <hr>
                    <p class="small mb-0">{{ $supplier->notes }}</p>
                @endif
            </div>
        </div>
        <div class="col-lg-8">
            <div class="rkd-surface p-3 mb-4">
                <h2 class="h6 fw-bold">Purchase history</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PO</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Ordered</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($supplier->purchases as $purchase)
                                <tr>
                                    <td><a href="{{ route('admin.purchases.show', $purchase) }}">{{ $purchase->po_number }}</a></td>
                                    <td>{{ $purchase->status }}</td>
                                    <td>{{ number_format((float) $purchase->grand_total, 2) }} {{ $purchase->currency_code }}</td>
                                    <td>{{ $purchase->ordered_at?->timezone(config('app.timezone'))->format('Y-m-d') ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-secondary">No purchases yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
