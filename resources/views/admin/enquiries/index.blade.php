@extends('layouts.admin')

@section('title', 'Enquiries')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Enquiries</h1>
            <p class="mb-0 text-secondary">Contact form messages from the storefront.</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                @foreach (['new', 'read', 'replied', 'closed'] as $option)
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
                        <th>From</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Received</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enquiries as $enquiry)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $enquiry->name }}</div>
                                <div class="small text-secondary">{{ $enquiry->email }}</div>
                            </td>
                            <td>{{ $enquiry->subject }}</td>
                            <td>{{ $enquiry->status }}</td>
                            <td class="small">{{ $enquiry->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.enquiries.show', $enquiry) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No enquiries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $enquiries->links() }}</div>
    </div>
@endsection
