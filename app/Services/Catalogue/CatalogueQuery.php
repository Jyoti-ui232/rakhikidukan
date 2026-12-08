<?php

namespace App\Services\Catalogue;

use App\Models\Category;
use App\Models\Product;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CatalogueQuery
{
    public const SORTS = [
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'popular' => 'Popularity',
        'relevance' => 'Relevance',
    ];

    public function __construct(
        private readonly ProductPricing $pricing,
        private readonly StorefrontContext $context,
    ) {}

    /**
     * @param  array{
     *     q?: string|null,
     *     category?: string|null,
     *     sort?: string|null,
     *     min_price?: float|string|null,
     *     max_price?: float|string|null,
     *     gift_wrap?: bool|string|null
     * }  $filters
     */
    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $sort = $this->normalizeSort($filters['sort'] ?? null, filled($filters['q'] ?? null));
        $countryId = $this->context->selectedCountryId();
        $iso2 = $this->context->selectedCountry()['iso2'];

        $query = Product::query()
            ->published()
            ->with(['primaryImage', 'prices', 'countryPrices.currency', 'categories'])
            ->search($filters['q'] ?? null);

        $this->applyAvailabilityFilter($query, $countryId);
        $this->applyCategoryFilter($query, $filters['category'] ?? null);
        $this->applyPriceFilters($query, $filters, $countryId, $iso2);
        $this->applyGiftWrapFilter($query, $filters['gift_wrap'] ?? null);
        $this->applySort($query, $sort, $countryId, $iso2, $filters['q'] ?? null);

        $paginator = $query->paginate($perPage)->withQueryString();
        $this->pricing->attachResolvedPrices($paginator->getCollection());

        return $paginator;
    }

    /**
     * @return Collection<int, array{type: string, label: string, url: string, meta?: string|null}>
     */
    public function suggestions(?string $term, int $limit = 8): Collection
    {
        $term = trim((string) $term);
        $limit = max(1, min(12, $limit));

        if (mb_strlen($term) < 2) {
            return collect();
        }

        $like = '%'.$this->escapeLike($term).'%';
        $prefix = $this->escapeLike($term).'%';
        $countryId = $this->context->selectedCountryId();

        $productsQuery = Product::query()
            ->published()
            ->with('primaryImage')
            ->where(function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            });

        $this->applyAvailabilityFilter($productsQuery, $countryId);

        $products = $productsQuery
            ->orderByRaw(
                'CASE
                    WHEN name LIKE ? THEN 0
                    WHEN sku LIKE ? THEN 1
                    WHEN name LIKE ? THEN 2
                    ELSE 3
                END',
                [$prefix, $prefix, $like]
            )
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'slug', 'sku']);

        $remaining = max(0, $limit - $products->count());

        $categories = $remaining > 0
            ? Category::query()
                ->active()
                ->where(function (Builder $builder) use ($like): void {
                    $builder->where('name', 'like', $like)
                        ->orWhere('slug', 'like', $like);
                })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit($remaining)
                ->get(['id', 'name', 'slug'])
            : collect();

        $items = $products->map(fn (Product $product): array => [
            'type' => 'product',
            'label' => $product->name,
            'url' => route('products.show', $product),
            'meta' => $product->sku,
        ]);

        $categoryItems = $categories->map(fn (Category $category): array => [
            'type' => 'category',
            'label' => $category->name,
            'url' => route('categories.show', $category),
            'meta' => 'Category',
        ]);

        return $items->concat($categoryItems)->values();
    }

    public function findPublishedBySlug(string $slug): ?Product
    {
        $product = Product::query()
            ->published()
            ->with([
                'images',
                'prices',
                'countryPrices.currency',
                'countryAvailabilities',
                'categories' => fn ($q) => $q->active(),
            ])
            ->where('slug', $slug)
            ->first();

        if ($product) {
            $product->setAttribute('resolved_price', $this->pricing->forProduct($product));
            $product->setAttribute('available_in_country', $this->isAvailableInSelectedCountry($product));
        }

        return $product;
    }

    public function isAvailableInSelectedCountry(Product $product): bool
    {
        $countryId = $this->context->selectedCountryId();

        if ($countryId === null) {
            return true;
        }

        $rows = $product->relationLoaded('countryAvailabilities')
            ? $product->countryAvailabilities
            : $product->countryAvailabilities()->get();

        $row = $rows->first(
            fn ($availability): bool => (int) $availability->country_id === $countryId
        );

        return $row === null || (bool) $row->is_available;
    }

    /**
     * @return Collection<int, Product>
     */
    public function related(Product $product, int $limit = 4)
    {
        $categoryIds = $product->categories->pluck('id');
        $countryId = $this->context->selectedCountryId();

        $query = Product::query()
            ->published()
            ->with(['primaryImage', 'prices', 'countryPrices.currency'])
            ->where('id', '!=', $product->id)
            ->when($categoryIds->isNotEmpty(), function (Builder $query) use ($categoryIds): void {
                $query->whereHas('categories', function (Builder $builder) use ($categoryIds): void {
                    $builder->whereIn('categories.id', $categoryIds);
                });
            });

        $this->applyAvailabilityFilter($query, $countryId);

        $related = $query
            ->orderByDesc('sales_count')
            ->limit($limit)
            ->get();

        return $this->pricing->attachResolvedPrices($related);
    }

    public function normalizeSort(?string $sort, bool $hasQuery = false): string
    {
        $sort = (string) $sort;

        if ($sort === '' && $hasQuery) {
            return 'relevance';
        }

        return array_key_exists($sort, self::SORTS) ? $sort : 'newest';
    }

    /**
     * @return array<string, string>
     */
    public function availableSorts(bool $hasQuery = false): array
    {
        $sorts = self::SORTS;

        if (! $hasQuery) {
            unset($sorts['relevance']);
        }

        return $sorts;
    }

    private function applyAvailabilityFilter(Builder $query, ?int $countryId): void
    {
        if ($countryId === null) {
            return;
        }

        $query->availableInCountry($countryId);
    }

    private function applyCategoryFilter(Builder $query, mixed $category): void
    {
        if (empty($category)) {
            return;
        }

        $slug = (string) $category;
        $query->whereHas('categories', function (Builder $builder) use ($slug): void {
            $builder->where('slug', $slug)->where('is_active', true);
        });
    }

    /**
     * @param  array{min_price?: float|string|null, max_price?: float|string|null}  $filters
     */
    private function applyPriceFilters(Builder $query, array $filters, ?int $countryId, string $iso2): void
    {
        $min = $this->nullableMoney($filters['min_price'] ?? null);
        $max = $this->nullableMoney($filters['max_price'] ?? null);

        if ($min === null && $max === null) {
            return;
        }

        if ($countryId !== null) {
            $query->whereHas('countryPrices', function (Builder $builder) use ($countryId, $min, $max): void {
                $builder->where('country_id', $countryId);

                if ($min !== null) {
                    $builder->whereRaw(
                        $this->effectivePriceExpression().' >= ?',
                        [$min]
                    );
                }

                if ($max !== null) {
                    $builder->whereRaw(
                        $this->effectivePriceExpression().' <= ?',
                        [$max]
                    );
                }
            });

            return;
        }

        $query->whereHas('prices', function (Builder $builder) use ($iso2, $min, $max): void {
            $builder->where('country_iso2', $iso2);

            if ($min !== null) {
                $builder->whereRaw(
                    $this->effectivePriceExpression().' >= ?',
                    [$min]
                );
            }

            if ($max !== null) {
                $builder->whereRaw(
                    $this->effectivePriceExpression().' <= ?',
                    [$max]
                );
            }
        });
    }

    private function applyGiftWrapFilter(Builder $query, mixed $giftWrap): void
    {
        if ($this->truthy($giftWrap)) {
            $query->where('gift_wrap_available', true);
        }
    }

    private function applySort(Builder $query, string $sort, ?int $countryId, string $iso2, ?string $term): void
    {
        match ($sort) {
            'price_asc', 'price_desc' => $this->applyPriceSort($query, $sort, $countryId, $iso2),
            'popular' => $query->orderByDesc('sales_count')->orderBy('name'),
            'relevance' => $this->applyRelevanceSort($query, $term),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }

    private function applyPriceSort(Builder $query, string $sort, ?int $countryId, string $iso2): void
    {
        $direction = $sort === 'price_asc' ? 'asc' : 'desc';

        if ($countryId !== null) {
            $query
                ->leftJoin('product_country_prices', function ($join) use ($countryId): void {
                    $join->on('product_country_prices.product_id', '=', 'products.id')
                        ->where('product_country_prices.country_id', '=', $countryId);
                })
                ->select('products.*')
                ->orderByRaw(
                    $this->effectivePriceExpression('product_country_prices').' '.$direction
                )
                ->orderBy('products.name');

            return;
        }

        $query
            ->leftJoin('product_prices', function ($join) use ($iso2): void {
                $join->on('product_prices.product_id', '=', 'products.id')
                    ->where('product_prices.country_iso2', '=', $iso2);
            })
            ->select('products.*')
            ->orderByRaw(
                $this->effectivePriceExpression('product_prices').' '.$direction
            )
            ->orderBy('products.name');
    }

    private function effectivePriceExpression(string $table = ''): string
    {
        $prefix = $table !== '' ? $table.'.' : '';
        $amount = 'COALESCE('.$prefix.'sale_price, '.$prefix.'regular_price)';

        return match (\Illuminate\Support\Facades\DB::connection()->getDriverName()) {
            'sqlite' => 'CAST('.$amount.' AS REAL)',
            default => 'CAST('.$amount.' AS DECIMAL(12,2))',
        };
    }

    private function applyRelevanceSort(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            $query->orderByDesc('sales_count')->orderBy('name');

            return;
        }

        $like = '%'.$this->escapeLike($term).'%';
        $prefix = $this->escapeLike($term).'%';

        $query->orderByRaw(
            'CASE
                WHEN name LIKE ? THEN 0
                WHEN sku LIKE ? THEN 1
                WHEN name LIKE ? THEN 2
                WHEN short_description LIKE ? THEN 3
                ELSE 4
            END',
            [$prefix, $prefix, $like, $like]
        )->orderByDesc('sales_count')->orderBy('name');
    }

    private function nullableMoney(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $amount = (float) $value;

        if ($amount < 0) {
            return null;
        }

        return number_format($amount, 2, '.', '');
    }

    private function truthy(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['%', '_'], ['\\%', '\\_'], $value);
    }

    public function activeCategoryBySlug(string $slug): ?Category
    {
        return Category::query()->active()->where('slug', $slug)->first();
    }
}
