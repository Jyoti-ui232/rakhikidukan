@extends('layouts.admin')

@section('title', 'Purchase reports')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Purchase &amp; valuation reports</h1>
            <p class="mb-0 text-secondary">Inventory value uses weighted average cost from stock-in / purchase receives.</p>
        </div>
        <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-secondary btn-sm">Back to POs</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="rkd-surface p-3">
                <div class="small text-secondary">On-hand units</div>
                <div class="h3 mb-0">{{ $valuation['units'] }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="rkd-surface p-3">
                <div class="small text-secondary">Inventory value</div>
                <div class="h3 mb-0">{{ $valuation['value'] }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="rkd-surface p-3">
                <div class="small text-secondary">SKU balances</div>
                <div class="h3 mb-0">{{ $valuation['lines'] }}</div>
            </div>
        </div>
    </div>

    <div class="rkd-surface p-3 mb-4">
        <h2 class="h6 fw-bold">Spend by supplier</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>POs</th>
                        <th>Spend</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bySupplier as $row)
                        <tr>
                            <td>{{ $row->supplier?->name }}</td>
                            <td>{{ $row->po_count }}</td>
                            <td>{{ number_format((float) $row->spend, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-secondary">No ordered/received POs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rkd-surface p-3">
        <h2 class="h6 fw-bold">Recent receipts</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>PO</th>
                        <th>Supplier</th>
                        <th>When</th>
                        <th>Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentReceipts as $receipt)
                        <tr>
                            <td>{{ $receipt->receipt_number }}</td>
                            <td>{{ $receipt->purchase?->po_number }}</td>
                            <td>{{ $receipt->purchase?->supplier?->name }}</td>
                            <td>{{ $receipt->received_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                            <td>{{ $receipt->admin?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No receipts posted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
