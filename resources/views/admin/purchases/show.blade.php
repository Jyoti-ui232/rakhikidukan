@extends('layouts.admin')

@section('title', $purchase->po_number)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $purchase->po_number }}</h1>
            <p class="mb-0 text-secondary">{{ $purchase->supplier?->name }} · {{ $purchase->warehouse?->name }} · <span class="badge text-bg-secondary">{{ $purchase->status }}</span></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($purchase->status === 'draft')
                @can('purchases.update')
                    <a href="{{ route('admin.purchases.edit', $purchase) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.purchases.mark-ordered', $purchase) }}">
                        @csrf
                        <button class="btn btn-rkd-maroon btn-sm" type="submit">Mark ordered</button>
                    </form>
                @endcan
            @endif
            @if ($purchase->canReceive())
                @can('purchases.update')
                    <a href="{{ route('admin.purchases.receive.create', $purchase) }}" class="btn btn-rkd-maroon btn-sm">Receive stock</a>
                @endcan
            @endif
            @if (! in_array($purchase->status, ['received', 'cancelled'], true) && $purchase->items->every(fn ($i) => $i->qty_received < 1))
                @can('purchases.update')
                    <form method="POST" action="{{ route('admin.purchases.cancel', $purchase) }}" onsubmit="return confirm('Cancel this PO?')">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm" type="submit">Cancel PO</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="rkd-surface p-3 mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Ordered</th>
                        <th>Received</th>
                        <th>Remaining</th>
                        <th>Unit cost</th>
                        <th>Line total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->items as $item)
                        <tr>
                            <td>{{ $item->product?->name }}</td>
                            <td>{{ $item->variant?->sku ?: $item->product?->sku }}</td>
                            <td>{{ $item->qty_ordered }}</td>
                            <td>{{ $item->qty_received }}</td>
                            <td>{{ $item->qtyRemaining() }}</td>
                            <td>{{ number_format((float) $item->unit_cost, 2) }}</td>
                            <td>{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="text-end mt-3 fw-semibold">Grand total: {{ number_format((float) $purchase->grand_total, 2) }} {{ $purchase->currency_code }}</div>
    </div>

    <div class="rkd-surface p-3">
        <h2 class="h6 fw-bold">Receipts</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>When</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchase->receipts as $receipt)
                        <tr>
                            <td>{{ $receipt->receipt_number }}</td>
                            <td>{{ $receipt->received_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                            <td>{{ $receipt->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-secondary">No receipts yet — stock has not increased from this PO.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
