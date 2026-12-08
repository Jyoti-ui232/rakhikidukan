@extends('layouts.admin')

@section('title', 'Coupons')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Coupons</h1>
            <p class="mb-0 text-secondary">Discount codes with usage limits and date windows.</p>
        </div>
        @can('coupons.create')
            <a href="{{ route('admin.coupons.create') }}" class="btn btn-rkd-maroon btn-sm">New coupon</a>
        @endcan
    </div>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Used</th>
                        <th>Active</th>
                        <th>Window</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td class="fw-semibold">{{ $coupon->code }}</td>
                            <td>{{ $coupon->type }}</td>
                            <td>
                                @if ($coupon->type === 'percent')
                                    {{ rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') }}%
                                @else
                                    {{ number_format((float) $coupon->value, 2) }}
                                @endif
                            </td>
                            <td>{{ $coupon->times_used }}@if ($coupon->usage_limit) / {{ $coupon->usage_limit }}@endif</td>
                            <td>{{ $coupon->is_active ? 'yes' : 'no' }}</td>
                            <td class="small text-secondary">
                                {{ $coupon->starts_at?->timezone(config('app.timezone'))->format('d M Y') ?? '—' }}
                                →
                                {{ $coupon->ends_at?->timezone(config('app.timezone'))->format('d M Y') ?? '—' }}
                            </td>
                            <td class="text-end">
                                @can('coupons.update')
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-secondary">No coupons yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $coupons->links() }}</div>
    </div>
@endsection
