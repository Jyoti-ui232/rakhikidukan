@extends('layouts.admin')

@section('title', 'New purchase order')

@section('content')
    <h1 class="h3 fw-bold mb-4">New purchase order</h1>
    <div class="rkd-surface p-4">
        <form method="POST" action="{{ route('admin.purchases.store') }}">
            @csrf
            @include('admin.purchases._form')
            <button class="btn btn-rkd-maroon mt-3" type="submit">Save draft</button>
            <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-secondary mt-3">Cancel</a>
        </form>
    </div>
@endsection
