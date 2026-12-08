@extends('layouts.admin')

@section('title', 'Pincode rules')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Pincode serviceability</h1>
            <p class="mb-0 text-secondary">Pattern or range rules per country. Extra fee/days apply when matched.</p>
        </div>
        <a href="{{ route('admin.shipping.methods.index') }}" class="btn btn-outline-secondary btn-sm">Back to shipping</a>
    </div>

    <div class="rkd-surface p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Check pincode</h2>
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Country</label>
                <select name="check_country_id" class="form-select" required>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected((string) request('check_country_id') === (string) $country->id)>{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Pincode</label>
                <input name="check_postal" class="form-control" value="{{ request('check_postal') }}" required>
            </div>
            <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Check</button></div>
        </form>
        @if ($check)
            <p class="mt-3 mb-0 {{ $check['serviceable'] ? 'text-success' : 'text-danger' }}">{{ $check['message'] }}</p>
        @endif
    </div>

    <div class="rkd-surface p-4 mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Country</th>
                        <th>Match</th>
                        <th>Serviceable</th>
                        <th>Extra</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rules as $rule)
                        <tr>
                            <td>{{ $rule->country?->name }}</td>
                            <td class="small">
                                @if ($rule->pattern) /{{ $rule->pattern }}/
                                @else {{ $rule->postal_from }}–{{ $rule->postal_to }}
                                @endif
                                @if ($rule->label) · {{ $rule->label }} @endif
                            </td>
                            <td>{{ $rule->is_serviceable ? 'yes' : 'no' }}</td>
                            <td class="small">{{ $rule->extra_days ?: 0 }}d / {{ $rule->extra_fee ?: '0.00' }}</td>
                            <td class="text-end">
                                @can('shipping.delete')
                                    <form method="POST" action="{{ route('admin.shipping.postal-codes.destroy', $rule) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No rules yet — all pincodes treated as serviceable.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $rules->links() }}</div>
    </div>

    @can('shipping.create')
        <div class="rkd-surface p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Import CSV</h2>
            <p class="small text-secondary">Columns: pattern, postal_from, postal_to, is_serviceable, extra_days, extra_fee, label. Up to 500 rows. The country is chosen here, not in the file.</p>
            <form method="POST" action="{{ route('admin.shipping.postal-codes.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Country</label>
                    <select name="country_id" class="form-select" required>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">CSV file</label>
                    <input type="file" name="file" accept=".csv,text/csv,text/plain" class="form-control" required>
                </div>
                <div class="col-md-3"><button class="btn btn-outline-secondary w-100" type="submit">Import</button></div>
            </form>
        </div>
        <div class="rkd-surface p-4">
            <h2 class="h5 fw-bold mb-3">Add rule</h2>
            <form method="POST" action="{{ route('admin.shipping.postal-codes.store') }}" class="row g-2">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">Country</label>
                    <select name="country_id" class="form-select" required>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Pattern (regex)</label>
                    <input name="pattern" class="form-control" placeholder="^4000">
                </div>
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input name="postal_from" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input name="postal_to" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Extra fee</label>
                    <input name="extra_fee" type="number" step="0.01" min="0" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Extra days</label>
                    <input name="extra_days" type="number" min="0" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Label</label>
                    <input name="label" class="form-control">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_serviceable" value="1" id="svc" checked>
                        <label class="form-check-label" for="svc">Serviceable</label>
                    </div>
                </div>
                <div class="col-12"><button class="btn btn-rkd-maroon btn-sm" type="submit">Save rule</button></div>
            </form>
        </div>
    @endcan
@endsection
