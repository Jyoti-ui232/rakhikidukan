@extends('layouts.storefront')

@section('title', ($page->meta_title ?: $page->title).' — '.config('app.name'))

@section('meta')
    @if ($page->meta_description)
        <meta name="description" content="{{ $page->meta_description }}">
    @endif
@endsection

@section('content')
    <div class="container py-5" style="max-width: 48rem;">
        <h1 class="h2 fw-bold mb-4">{{ $page->title }}</h1>
        <div class="rkd-cms-body">{!! $page->body !!}</div>
    </div>
@endsection
