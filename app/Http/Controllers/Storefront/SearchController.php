<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Catalogue\CatalogueQuery;
use App\Services\Catalogue\ProductPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private readonly CatalogueQuery $catalogue,
        private readonly ProductPricing $pricing,
    ) {}

    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->limit(100)->toString();

        $filters = [
            'q' => $term,
            'category' => $request->string('category')->trim()->toString() ?: null,
            'sort' => $request->string('sort')->toString(),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'gift_wrap' => $request->boolean('gift_wrap') ? '1' : null,
        ];

        $hasQuery = filled($term);
        $sort = $this->catalogue->normalizeSort($filters['sort'], $hasQuery);
        $filters['sort'] = $sort;

        $products = $this->catalogue->paginate($filters, 12);
        $categories = Category::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'group_key']);

        $activeCategory = $filters['category']
            ? $this->catalogue->activeCategoryBySlug($filters['category'])
            : null;

        $popularSearches = config('storefront.discovery.popular_searches', []);
        $noResults = $hasQuery && $products->total() === 0;

        return view($noResults ? 'storefront.search.no-results' : 'storefront.catalogue.index', [
            'heading' => $hasQuery ? 'Search results' : 'Search gifts',
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
            'sort' => $sort,
            'sorts' => $this->catalogue->availableSorts($hasQuery),
            'activeCategory' => $activeCategory,
            'pricing' => $this->pricing,
            'isSearch' => true,
            'term' => $term,
            'popularSearches' => $popularSearches,
            'suggestedCategories' => $categories->take(6),
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->limit(100)->toString();
        $suggestions = $this->catalogue->suggestions($term, 8);

        return response()->json([
            'q' => $term,
            'suggestions' => $suggestions,
            'search_url' => route('search', array_filter(['q' => $term])),
            'popular' => $term === '' || mb_strlen($term) < 2
                ? config('storefront.discovery.popular_searches', [])
                : [],
        ]);
    }
}
