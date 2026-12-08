@extends('layouts.admin')

@section('title', 'Receive '.$purchase->po_number)

@section('content')
    <h1 class="h3 fw-bold mb-1">Receive {{ $purchase->po_number }}</h1>
    <p class="text-secondary mb-4">Stock increases only when this form is posted. Fully received POs reject further receives. Duplicate idempotency keys return the original receipt.</p>

    <div class="rkd-surface p-4">
        <form method="POST" action="{{ route('admin.purchases.receive.store', $purchase) }}">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

            @foreach ($purchase->items as $index => $item)
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-6">
                        <div class="fw-semibold">{{ $item->product?->name }}</div>
                        <div class="small text-secondary">{{ $item->variant?->sku }} · remaining {{ $item->qtyRemaining() }}</div>
                        <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $item->id }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Qty to receive</label>
                        <input type="number" min="0" max="{{ $item->qtyRemaining() }}" name="items[{{ $index }}][qty]" class="form-control" value="{{ old('items.'.$index.'.qty', $item->qtyRemaining()) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Unit cost</label>
                        <input type="text" class="form-control" value="{{ number_format((float) $item->unit_cost, 2) }}" disabled>
                    </div>
                </div>
            @endforeach

            <div class="mb-3">
                <label for="notes" class="form-label">Notes</label>
                <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
            </div>

            @error('items')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            @error('purchase')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

            <button class="btn btn-rkd-maroon" type="submit">Post receipt &amp; add stock</button>
            <a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
@endsection
