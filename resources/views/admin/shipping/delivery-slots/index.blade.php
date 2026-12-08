@extends('layouts.admin')

@section('title', 'Delivery slots')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Delivery slots</h1>
            <p class="mb-0 text-secondary">Optional checkout windows. A fee is added to the order total only when the shopper picks that slot.</p>
        </div>
        <a href="{{ route('admin.shipping.methods.index') }}" class="btn btn-outline-secondary btn-sm">Back to shipping</a>
    </div>

    <div class="row g-4">
        @foreach ($slots as $slot)
            <div class="col-lg-6">
                <form method="POST" action="{{ route('admin.shipping.delivery-slots.update', $slot) }}" class="rkd-surface p-4 h-100">
                    @csrf
                    @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input name="name" class="form-control" value="{{ $slot->name }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Time range</label>
                            <input name="time_range" class="form-control" value="{{ $slot->time_range }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                @foreach (['standard' => 'Standard', 'same_day' => 'Same day', 'fixed' => 'Fixed'] as $value => $label)
                                    <option value="{{ $value }}" @selected($slot->type === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Extra charge</label>
                            <input name="extra_charge" type="number" step="0.01" min="0" class="form-control" value="{{ $slot->extra_charge }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sort</label>
                            <input name="sort_order" type="number" min="0" class="form-control" value="{{ $slot->sort_order }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active_{{ $slot->id }}" @checked($slot->is_active)>
                                <label class="form-check-label" for="active_{{ $slot->id }}">Active</label>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        @can('shipping.update')
                            <button class="btn btn-rkd-maroon btn-sm" type="submit">Save</button>
                        @endcan
                    </div>
                </form>
                @can('shipping.delete')
                    <form method="POST" action="{{ route('admin.shipping.delivery-slots.destroy', $slot) }}" class="mt-2" onsubmit="return confirm('Delete this slot?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                    </form>
                @endcan
            </div>
        @endforeach
    </div>

    @can('shipping.create')
        <form method="POST" action="{{ route('admin.shipping.delivery-slots.store') }}" class="rkd-surface p-4 mt-4">
            @csrf
            <h2 class="h5 fw-bold mb-3">Add slot</h2>
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label">Name</label>
                    <input name="name" class="form-control" required placeholder="Morning">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Time range</label>
                    <input name="time_range" class="form-control" placeholder="9:00–12:00">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="standard">Standard</option>
                        <option value="same_day">Same day</option>
                        <option value="fixed">Fixed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Extra charge</label>
                    <input name="extra_charge" type="number" step="0.01" min="0" class="form-control" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sort</label>
                    <input name="sort_order" type="number" min="0" class="form-control" value="0">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="new_active" checked>
                        <label class="form-check-label" for="new_active">Active</label>
                    </div>
                </div>
                <div class="col-12"><button class="btn btn-rkd-maroon btn-sm" type="submit">Save slot</button></div>
            </div>
        </form>
    @endcan
@endsection
