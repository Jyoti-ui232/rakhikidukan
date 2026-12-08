@extends('layouts.admin')

@section('title', 'Countries')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Countries</h1>
            <p class="mb-0 text-secondary">Destinations, currencies, and shipping flags.</p>
        </div>
        @can('countries.create')
            <a href="{{ route('admin.countries.create') }}" class="btn btn-rkd-maroon">Add country</a>
        @endcan
    </div>
    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-9"><label class="form-label" for="q">Search</label><input id="q" name="q" type="search" class="form-control" value="{{ request('q') }}"></div>
            <div class="col-md-3"><button class="btn btn-rkd-maroon w-100" type="submit">Filter</button></div>
        </div>
    </form>
    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>ISO2</th>
                        <th>Currency</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($countries as $country)
                        <tr>
                            <td class="fw-semibold">{{ $country->name }} @if($country->is_default)<span class="badge text-bg-warning">Default</span>@endif</td>
                            <td>{{ $country->iso2 }}</td>
                            <td>{{ $country->defaultCurrency?->code }}</td>
                            <td>{{ $country->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="text-end">@can('countries.update')<a href="{{ route('admin.countries.edit', $country) }}" class="btn btn-sm btn-outline-secondary">Edit</a>@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No countries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $countries->links() }}</div>
    </div>
@endsection
