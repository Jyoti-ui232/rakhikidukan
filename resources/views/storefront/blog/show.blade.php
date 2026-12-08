@extends('layouts.storefront')
@section('title', ($post->meta_title ?: $post->title).' — '.config('app.name'))
@section('meta')
    @if ($post->meta_description)
        <meta name="description" content="{{ $post->meta_description }}">
    @endif
@endsection
@section('content')
    <div class="container py-5" style="max-width: 48rem;">
        <p class="mb-2"><a href="{{ route('blog.index') }}" class="small">&larr; Blog</a></p>
        <h1 class="h2 fw-bold mb-3">{{ $post->title }}</h1>
        @if ($post->category)
            <p class="small text-secondary">{{ $post->category->name }}</p>
        @endif
        <div class="rkd-cms-body">{!! $post->body !!}</div>
    </div>
@endsection
