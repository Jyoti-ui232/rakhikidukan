@extends('layouts.storefront')

@section('title', 'Addresses — '.config('app.name'))

@section('content')
    <div class="container py-5">
        <h1 class="h3 fw-bold mb-3">Addresses</h1>
        @include('storefront.account.partials.nav')

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @include('storefront.partials.form-errors')

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="rkd-surface p-4">
                    <h2 class="h5 fw-bold mb-3">Add address</h2>
                    <form method="POST" action="{{ route('account.addresses.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="type">Type</label>
                            <select id="type" name="type" class="form-select" required>
                                <option value="shipping" @selected(old('type', 'shipping') === 'shipping')>Shipping</option>
                                <option value="billing" @selected(old('type') === 'billing')>Billing</option>
                            </select>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="first_name">First name</label>
                                <input id="first_name" name="first_name" class="form-control" required value="{{ old('first_name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="last_name">Last name</label>
                                <input id="last_name" name="last_name" class="form-control" required value="{{ old('last_name') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="phone">Phone</label>
                            <input id="phone" name="phone" class="form-control" value="{{ old('phone') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="line1">Address line 1</label>
                            <input id="line1" name="line1" class="form-control" required value="{{ old('line1') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="line2">Address line 2</label>
                            <input id="line2" name="line2" class="form-control" value="{{ old('line2') }}">
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="city">City</label>
                                <input id="city" name="city" class="form-control" required value="{{ old('city') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="state">State</label>
                                <input id="state" name="state" class="form-control" value="{{ old('state') }}">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="postal_code">Postal code</label>
                                <input id="postal_code" name="postal_code" class="form-control" required value="{{ old('postal_code') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="country_iso2">Country</label>
                                <select id="country_iso2" name="country_iso2" class="form-select" required>
                                    @foreach ($countries as $country)
                                        <option value="{{ $country['iso2'] }}" @selected(old('country_iso2', $storefront['country']['iso2'] ?? 'IN') === $country['iso2'])>
                                            {{ $country['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default" @checked(old('is_default'))>
                            <label class="form-check-label" for="is_default">Set as default for this type</label>
                        </div>
                        <button type="submit" class="btn btn-rkd-maroon">Save address</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-7">
                @forelse ($addresses as $address)
                    <div class="rkd-surface p-4 mb-3">
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <div>
                                <span class="badge text-bg-secondary text-uppercase">{{ $address->type }}</span>
                                @if ($address->is_default)
                                    <span class="badge text-bg-success">Default</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </div>
                        <p class="mb-1 fw-semibold">{{ $address->first_name }} {{ $address->last_name }}</p>
                        <p class="mb-1 small">{{ $address->line1 }}@if($address->line2), {{ $address->line2 }}@endif</p>
                        <p class="mb-1 small">{{ $address->city }}@if($address->state), {{ $address->state }}@endif {{ $address->postal_code }}</p>
                        <p class="mb-0 small">{{ $address->country_iso2 }}@if($address->phone) · {{ $address->phone }}@endif</p>
                    </div>
                @empty
                    <div class="rkd-surface p-4">
                        <p class="mb-0 text-secondary">No saved addresses yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
