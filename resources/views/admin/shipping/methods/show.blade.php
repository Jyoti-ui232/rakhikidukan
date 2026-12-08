@extends('layouts.admin')

@section('title', $method->name.' rates')

@section('content')
    <p class="mb-1"><a href="{{ route('admin.shipping.methods.index') }}" class="small">&larr; Shipping</a></p>
    <h1 class="h3 fw-bold mb-4">{{ $method->name }} rates</h1>

    <div class="rkd-surface p-4 mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Country</th>
                        <th>Zone</th>
                        <th>Price</th>
                        <th>Free over</th>
                        <th>Estimate</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($method->rates as $rate)
                        <tr>
                            <td>{{ $rate->country?->name ?: '—' }}</td>
                            <td>{{ $rate->zone?->name ?: '—' }}</td>
                            <td>{{ number_format((float) $rate->price, 2) }}</td>
                            <td>{{ $rate->free_over_amount !== null ? number_format((float) $rate->free_over_amount, 2) : '—' }}</td>
                            <td class="small">{{ $rate->estimate_min_days }}–{{ $rate->estimate_max_days }} days</td>
                            <td class="text-end">
                                @can('shipping.delete')
                                    <form method="POST" action="{{ route('admin.shipping.methods.rates.destroy', [$method, $rate]) }}" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No rates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('shipping.create')
        <div class="rkd-surface p-4">
            <h2 class="h5 fw-bold mb-3">Add rate</h2>
            <form method="POST" action="{{ route('admin.shipping.methods.rates.store', $method) }}" class="row g-2">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Country</label>
                    <select name="country_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Zone</label>
                    <select name="shipping_zone_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($zones as $zone)
                            <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Price</label>
                    <input name="price" type="number" step="0.01" min="0" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Free over</label>
                    <input name="free_over_amount" type="number" step="0.01" min="0" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Min days</label>
                    <input name="estimate_min_days" type="number" min="0" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Max days</label>
                    <input name="estimate_max_days" type="number" min="0" class="form-control">
                </div>
                <div class="col-12">
                    <button class="btn btn-rkd-maroon btn-sm" type="submit">Save rate</button>
                </div>
            </form>
        </div>
    @endcan
@endsection
