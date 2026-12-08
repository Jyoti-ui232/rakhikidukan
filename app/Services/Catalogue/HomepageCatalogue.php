<?php

namespace App\Services\Catalogue;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Country;
use App\Models\Product;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HomepageCatalogue
{
    public function __construct(
        private readonly StorefrontContext $context,
        private readonly ProductPricing $pricing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function sections(): array
    {
        $iso2 = strtoupper((string) ($this->context->selectedCountry()['iso2'] ?? 'IN'));
        $cacheKey = 'storefront.homepage.'.$iso2;

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($iso2): array {
            $limits = config('storefront.homepage.limits', []);

            return [
                'banners' => Banner::query()
                    ->active()
                    ->forCountry($iso2)
                    ->orderBy('sort_order')
                    ->get(),
                'featured_categories' => Category::query()
                    ->active()
                    ->featured()
                    ->orderBy('sort_order')
                    ->limit((int) ($limits['featured_categories'] ?? 8))
                    ->get(),
                'bestsellers' => $this->productsByFlag('is_bestseller', (int) ($limits['bestsellers'] ?? 8)),
                'trending' => $this->productsByFlag('is_trending', (int) ($limits['trending'] ?? 8)),
                'new_arrivals' => $this->productsByFlag('is_new', (int) ($limits['new_arrivals'] ?? 8)),
                'festival_categories' => Category::query()
                    ->active()
                    ->where('group_key', 'festivals')
                    ->orderBy('sort_order')
                    ->limit((int) ($limits['festival_categories'] ?? 6))
                    ->get(),
                'occasion_categories' => Category::query()
                    ->active()
                    ->where('group_key', 'by-relation')
                    ->orderBy('sort_order')
                    ->limit((int) ($limits['occasion_categories'] ?? 6))
                    ->get(),
                'promos' => $this->productsByFlag('is_featured', (int) ($limits['promos'] ?? 4)),
            ];
        });
    }

    public static function clearCache(): void
    {
        $codes = Country::query()->pluck('iso2')->all();
        if ($codes === []) {
            $codes = ['IN'];
        }

        foreach ($codes as $code) {
            Cache::forget('storefront.homepage.'.strtoupper((string) $code));
        }
    }

    /**
     * @return Collection<int, Product>
     */
    private function productsByFlag(string $flag, int $limit): Collection
    {
        $countryId = $this->context->selectedCountryId();

        $query = Product::query()
            ->published()
            ->with(['primaryImage', 'prices', 'countryPrices.currency'])
            ->where($flag, true);

        if ($countryId !== null) {
            $query->availableInCountry($countryId);
        }

        $products = $query
            ->orderByDesc('sales_count')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        return $this->pricing->attachResolvedPrices($products);
    }
}
