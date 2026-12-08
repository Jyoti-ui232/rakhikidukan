<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Catalogue\CatalogueQuery;
use App\Services\Catalogue\ProductPricing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function __construct(
        private readonly CatalogueQuery $catalogue,
        private readonly ProductPricing $pricing,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->limit(100)->toString(),
            'category' => $request->string('category')->trim()->toString() ?: null,
            'sort' => $request->string('sort')->toString(),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'gift_wrap' => $request->boolean('gift_wrap') ? '1' : null,
        ];

        $hasQuery = filled($filters['q']);
        $sort = $this->catalogue->normalizeSort($filters['sort'], $hasQuery);
        $filters['sort'] = $sort;
        $products = $this->catalogue->paginate($filters, 12);
        $categories = \App\Models\Category::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'group_key']);

        $activeCategory = $filters['category']
            ? $this->catalogue->activeCategoryBySlug($filters['category'])
            : null;

        $heading = $activeCategory?->name
            ?? ($hasQuery ? 'Search results' : 'All gifts');

        return view('storefront.catalogue.index', [
            'heading' => $heading,
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
            'sort' => $sort,
            'sorts' => $this->catalogue->availableSorts($hasQuery),
            'activeCategory' => $activeCategory,
            'pricing' => $this->pricing,
        ]);
    }
}
