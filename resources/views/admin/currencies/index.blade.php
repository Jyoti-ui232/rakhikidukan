@extends('layouts.admin')

@section('title', 'Currencies')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Currencies</h1>
            <p class="mb-0 text-secondary">Codes, symbols, and manual exchange rates for suggestions.</p>
        </div>
        @can('currencies.create')
            <a href="{{ route('admin.currencies.create') }}" class="btn btn-rkd-maroon">Add currency</a>
        @endcan
    </div>
    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Symbol</th>
                        <th>Decimals</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($currencies as $currency)
                        <tr>
                            <td class="fw-semibold">{{ $currency->code }} @if($currency->is_default)<span class="badge text-bg-warning">Default</span>@endif</td>
                            <td>{{ $currency->name }}</td>
                            <td>{{ $currency->symbol }}</td>
                            <td>{{ $currency->decimal_places }}</td>
                            <td>{{ $currency->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="text-end">@can('currencies.update')<a href="{{ route('admin.currencies.edit', $currency) }}" class="btn btn-sm btn-outline-secondary">Edit</a>@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No currencies yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $currencies->links() }}</div>
    </div>
@endsection
