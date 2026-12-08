@extends('layouts.storefront')

@section('title', $title.' — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-5">
        <div class="rkd-surface p-4 p-md-5 col-lg-8">
            <h1 class="h3 fw-bold mb-3">{{ $heading }}</h1>
            <p class="mb-3">{{ $message }}</p>
            @if (filled($term))
                <p class="mb-4">You searched for <strong>{{ $term }}</strong>.</p>
            @endif
            <a href="{{ route('home') }}" class="btn btn-rkd-maroon">Back to home</a>
        </div>
    </div>
@endsection
