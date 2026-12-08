@extends('layouts.admin')

@section('title', 'Reviews')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Reviews</h1>
            <p class="mb-0 text-secondary">Moderate customer ratings before they appear on product pages.</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                @foreach (['pending', 'approved', 'rejected'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary" type="submit">Filter</button>
        </form>
    </div>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Customer</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $review->product?->name }}</div>
                                <div class="small text-secondary">{{ $review->title }}</div>
                                <div class="small">{{ \Illuminate\Support\Str::limit($review->body, 120) }}</div>
                            </td>
                            <td class="small">{{ $review->user?->email }}</td>
                            <td>{{ $review->rating }}/5</td>
                            <td>{{ $review->status }}</td>
                            <td class="text-end">
                                @can('reviews.update')
                                    @if ($review->status !== 'approved')
                                        <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-rkd-maroon" type="submit">Approve</button>
                                        </form>
                                    @endif
                                    @if ($review->status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.reviews.reject', $review) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">Reject</button>
                                        </form>
                                    @endif
                                @endcan
                                @can('reviews.delete')
                                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="d-inline" onsubmit="return confirm('Delete review?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No reviews.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $reviews->links() }}</div>
    </div>
@endsection
