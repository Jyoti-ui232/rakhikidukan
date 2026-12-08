@extends('layouts.admin')

@section('title', 'Couriers')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Courier providers</h1>
            <p class="mb-0 text-secondary">Labels are stored only after a live provider confirms booking. Manual never invents AWB/labels.</p>
        </div>
        <a href="{{ route('admin.shipping.methods.index') }}" class="btn btn-outline-secondary btn-sm">Back to shipping</a>
    </div>

    <div class="rkd-surface p-4 mb-4">
        <ul class="list-unstyled mb-0">
            @forelse ($couriers as $courier)
                <li class="border-bottom py-3">
                    <div class="d-flex justify-content-between gap-2">
                        <div>
                            <strong>{{ $courier->name }}</strong>
                            <div class="small text-secondary">
                                {{ $courier->code }} · provider {{ $courier->provider }} ·
                                booking {{ $courier->supports_booking ? 'enabled' : 'disabled' }} ·
                                {{ $courier->is_active ? 'active' : 'off' }}
                            </div>
                        </div>
                    </div>
                    @can('shipping.update')
                        <form method="POST" action="{{ route('admin.shipping.couriers.update', $courier) }}" class="row g-2 mt-2">
                            @csrf @method('PUT')
                            <div class="col-md-3"><input name="name" class="form-control form-control-sm" value="{{ $courier->name }}" required></div>
                            <div class="col-md-2"><input name="code" class="form-control form-control-sm" value="{{ $courier->code }}" required></div>
                            <div class="col-md-2">
                                <select name="provider" class="form-select form-select-sm">
                                    @foreach ($providers as $key => $meta)
                                        <option value="{{ $key }}" @selected($courier->provider === $key)>{{ $key }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><input name="tracking_url_template" class="form-control form-control-sm" value="{{ $courier->tracking_url_template }}" placeholder="https://…/{tracking}"></div>
                            <div class="col-md-1 form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($courier->is_active)>
                            </div>
                            <div class="col-md-1"><button class="btn btn-sm btn-outline-secondary w-100" type="submit">Save</button></div>
                        </form>
                    @endcan
                </li>
            @empty
                <li class="text-secondary">No couriers configured.</li>
            @endforelse
        </ul>
    </div>

    @can('shipping.create')
        <div class="rkd-surface p-4">
            <h2 class="h5 fw-bold mb-3">Add courier</h2>
            <form method="POST" action="{{ route('admin.shipping.couriers.store') }}" class="row g-2">
                @csrf
                <div class="col-md-3"><input name="name" class="form-control" placeholder="Name" required></div>
                <div class="col-md-2"><input name="code" class="form-control" placeholder="code" required></div>
                <div class="col-md-2">
                    <select name="provider" class="form-select">
                        @foreach ($providers as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] ?? $key }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><input name="tracking_url_template" class="form-control" placeholder="https://track.example/{tracking}"></div>
                <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Create</button></div>
            </form>
        </div>
    @endcan
@endsection
