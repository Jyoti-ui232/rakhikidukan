@extends('layouts.admin')

@section('title', 'Edit coupon')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">Edit coupon</h1>
        @can('coupons.delete')
            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete this unused coupon?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
            </form>
        @endcan
    </div>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
            @method('PUT')
            @include('admin.coupons._form', ['coupon' => $coupon])
            <button class="btn btn-rkd-maroon mt-3" type="submit">Save</button>
        </form>
    </div>
@endsection
