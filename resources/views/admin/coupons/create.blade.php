@extends('layouts.admin')

@section('title', 'New coupon')

@section('content')
    <h1 class="h3 fw-bold mb-4">New coupon</h1>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.coupons.store') }}">
            @include('admin.coupons._form', ['coupon' => $coupon])
            <button class="btn btn-rkd-maroon mt-3" type="submit">Create</button>
        </form>
    </div>
@endsection
