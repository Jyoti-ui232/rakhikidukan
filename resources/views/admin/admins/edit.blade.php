@extends('layouts.admin')

@section('title', 'Edit admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">Edit admin</h1>
        @can('admins.delete')
            @if (! auth('admin')->user()->is($adminUser))
                <form method="POST" action="{{ route('admin.admins.destroy', $adminUser) }}" onsubmit="return confirm('Delete this admin user?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                </form>
            @endif
        @endcan
    </div>

    <form method="POST" action="{{ route('admin.admins.update', $adminUser) }}" class="rkd-surface p-4">
        @csrf
        @method('PUT')
        @include('admin.admins._form', ['adminUser' => $adminUser])
        <button type="submit" class="btn btn-rkd-maroon">Save changes</button>
        <a href="{{ route('admin.admins.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
