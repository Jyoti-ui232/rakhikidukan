<?php

namespace App\Services\Storefront;

use App\Models\Product;
use App\Services\Catalogue\ProductPricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class RecentlyViewedStore
{
    public const SESSION_KEY = 'storefront.recently_viewed_product_ids';

    public function __construct(
        private readonly ProductPricing $pricing,
    ) {}

    /**
     * @return array<int, int>
     */
    public function ids(): array
    {
        $ids = Session::get(self::SESSION_KEY, []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public function remember(Product $product): void
    {
        if (! $product->is_active) {
            return;
        }

        $ids = array_values(array_filter(
            $this->ids(),
            fn (int $id): bool => $id !== $product->id
        ));

        array_unshift($ids, $product->id);

        $limit = (int) config('storefront.discovery.recently_viewed_limit', 8);
        Session::put(self::SESSION_KEY, array_slice($ids, 0, max(1, $limit)));
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(?int $excludeId = null, ?int $limit = null): Collection
    {
        $ids = $this->ids();

        if ($excludeId !== null) {
            $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $excludeId));
        }

        $limit ??= (int) config('storefront.discovery.recently_viewed_limit', 8);
        $ids = array_slice($ids, 0, max(1, $limit));

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->published()
            ->with(['primaryImage', 'prices'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $product): int => array_search($product->id, $ids, true))
            ->values();

        return $this->pricing->attachResolvedPrices($products);
    }
}
