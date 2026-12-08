@extends('layouts.admin')

@section('title', 'Enquiry')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.enquiries.index') }}" class="small">← Enquiries</a>
        <h1 class="h3 fw-bold mt-2 mb-1">{{ $enquiry->subject }}</h1>
        <p class="mb-0 text-secondary">{{ $enquiry->name }} · {{ $enquiry->email }}@if($enquiry->phone) · {{ $enquiry->phone }}@endif</p>
    </div>

    <div class="rkd-surface p-4 mb-4">
        <p class="mb-0" style="white-space: pre-wrap;">{{ $enquiry->message }}</p>
    </div>

    @can('enquiries.update')
        <div class="rkd-surface p-4" style="max-width: 40rem;">
            <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label" for="status">Status</label>
                    <select id="status" name="status" class="form-select">
                        @foreach (['new', 'read', 'replied', 'closed'] as $option)
                            <option value="{{ $option }}" @selected(old('status', $enquiry->status) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="admin_notes">Admin notes</label>
                    <textarea id="admin_notes" name="admin_notes" class="form-control" rows="4">{{ old('admin_notes', $enquiry->admin_notes) }}</textarea>
                </div>
                <button class="btn btn-rkd-maroon" type="submit">Save</button>
            </form>
        </div>
    @endcan
@endsection
