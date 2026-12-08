@extends('layouts.storefront')

@section('title', 'No gifts found — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex,follow">
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="rkd-surface p-4 p-md-5 mb-4">
            <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">Search</p>
            <h1 class="h2 fw-bold mb-3">No gifts match “{{ $term }}”</h1>
            <p class="mb-4 text-secondary">Try a shorter word, another spelling, or browse a collection below. Cart and checkout still open later — discovery works now.</p>

            <form method="GET" action="{{ route('search') }}" class="row g-3 align-items-end col-lg-8">
                <div class="col-md-8">
                    <label class="form-label" for="no-results-q">Search again</label>
                    <input id="no-results-q" type="search" name="q" value="{{ $term }}" class="form-control" maxlength="100">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-rkd-maroon w-100">Search</button>
                </div>
            </form>
        </div>

        @if (! empty($popularSearches))
            <section class="mb-5">
                <h2 class="h5 fw-bold mb-3">Popular searches</h2>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($popularSearches as $popular)
                        <a class="rkd-search-chip" href="{{ route('search', ['q' => $popular]) }}">{{ $popular }}</a>
                    @endforeach
                </div>
            </section>
        @endif

        @if (($suggestedCategories ?? collect())->isNotEmpty())
            <section class="mb-5">
                <h2 class="h5 fw-bold mb-3">Browse collections</h2>
                <div class="row g-3">
                    @foreach ($suggestedCategories as $category)
                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="{{ route('categories.show', $category) }}" class="rkd-category-tile text-decoration-none">
                                <span class="rkd-category-tile-label">{{ $category->name }}</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary">View all gifts</a>
    </div>
@endsection
