@extends('layouts.storefront')
@section('title', 'Blog — '.config('app.name'))
@section('content')
    <div class="container py-5">
        <h1 class="h2 fw-bold mb-4">Blog</h1>
        @if ($categories->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="{{ route('blog.index') }}" class="btn btn-sm {{ request('category') ? 'btn-outline-secondary' : 'btn-rkd-maroon' }}">All</a>
                @foreach ($categories as $category)
                    <a href="{{ route('blog.index', ['category' => $category->slug]) }}" class="btn btn-sm {{ request('category') === $category->slug ? 'btn-rkd-maroon' : 'btn-outline-secondary' }}">{{ $category->name }}</a>
                @endforeach
            </div>
        @endif
        <div class="row g-4">
            @forelse ($posts as $post)
                <div class="col-md-4">
                    <a href="{{ route('blog.show', $post) }}" class="text-decoration-none text-reset">
                        <h2 class="h5 fw-bold">{{ $post->title }}</h2>
                        <p class="small text-secondary mb-0">{{ $post->excerpt }}</p>
                    </a>
                </div>
            @empty
                <p class="text-secondary">No posts published yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $posts->links() }}</div>
    </div>
@endsection
