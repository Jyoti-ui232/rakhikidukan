@extends('layouts.admin')

@section('title', 'Shipping')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Shipping</h1>
            <p class="mb-0 text-secondary">Methods, country/zone rates, free-shipping thresholds.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.shipping.postal-codes.index') }}" class="btn btn-outline-secondary btn-sm">Pincodes</a>
            <a href="{{ route('admin.shipping.couriers.index') }}" class="btn btn-outline-secondary btn-sm">Couriers</a>
            <a href="{{ route('admin.shipping.delivery-slots.index') }}" class="btn btn-outline-secondary btn-sm">Delivery slots</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Methods</h2>
                <ul class="list-unstyled mb-4">
                    @forelse ($methods as $method)
                        <li class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div>
                                <strong>{{ $method->name }}</strong>
                                <span class="small text-secondary">({{ $method->code }}) · {{ $method->rates_count }} rates · {{ $method->is_active ? 'active' : 'off' }}</span>
                            </div>
                            <a href="{{ route('admin.shipping.methods.show', $method) }}" class="btn btn-sm btn-outline-secondary">Rates</a>
                        </li>
                    @empty
                        <li class="text-secondary">No methods yet.</li>
                    @endforelse
                </ul>

                @can('shipping.create')
                    <form method="POST" action="{{ route('admin.shipping.methods.store') }}">
                        @csrf
                        <h3 class="h6">Add method</h3>
                        <div class="mb-2"><input name="name" class="form-control" placeholder="Name" required></div>
                        <div class="mb-2"><input name="code" class="form-control" placeholder="code" required></div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="method_active" checked>
                            <label class="form-check-label" for="method_active">Active</label>
                        </div>
                        <button class="btn btn-rkd-maroon btn-sm" type="submit">Create method</button>
                    </form>
                @endcan
            </div>
        </div>
        <div class="col-lg-6">
            <div class="rkd-surface p-4">
                <h2 class="h5 fw-bold mb-3">Zones</h2>
                <ul class="list-unstyled mb-4">
                    @forelse ($zones as $zone)
                        <li class="border-bottom py-2">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $zone->name }}</strong>
                                <a href="{{ route('admin.shipping.zones.edit', $zone) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            </div>
                            <div class="small text-secondary">
                                {{ $zone->code }} ·
                                {{ $zone->countries->pluck('iso2')->join(', ') ?: 'no countries' }}
                            </div>
                        </li>
                    @empty
                        <li class="text-secondary">No zones yet.</li>
                    @endforelse
                </ul>

                @can('shipping.create')
                    <form method="POST" action="{{ route('admin.shipping.zones.store') }}">
                        @csrf
                        <h3 class="h6">Add zone</h3>
                        <div class="mb-2"><input name="name" class="form-control" placeholder="Name" required></div>
                        <div class="mb-2"><input name="code" class="form-control" placeholder="code" required></div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="zone_active" checked>
                            <label class="form-check-label" for="zone_active">Active</label>
                        </div>
                        <button class="btn btn-rkd-maroon btn-sm" type="submit">Create zone</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
@endsection
