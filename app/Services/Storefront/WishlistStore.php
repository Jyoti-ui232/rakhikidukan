<?php

namespace App\Services\Storefront;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Catalogue\ProductPricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class WishlistStore
{
    public const SESSION_KEY = 'storefront.wishlist_product_ids';

    public function __construct(
        private readonly ProductPricing $pricing,
    ) {}

    /**
     * @return array<int, int>
     */
    public function ids(): array
    {
        $user = Auth::guard('web')->user();

        if ($user) {
            return Wishlist::query()
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->pluck('product_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $ids = Session::get(self::SESSION_KEY, []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public function count(): int
    {
        return count($this->ids());
    }

    public function contains(int|Product $product): bool
    {
        $id = $product instanceof Product ? $product->id : $product;

        return in_array($id, $this->ids(), true);
    }

    public function add(Product $product): bool
    {
        if (! $product->is_active) {
            return false;
        }

        $user = Auth::guard('web')->user();

        if ($user) {
            $exists = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();

            if ($exists) {
                return false;
            }

            $limit = (int) config('storefront.discovery.wishlist_limit', 48);
            $count = Wishlist::query()->where('user_id', $user->id)->count();

            if ($count >= max(1, $limit)) {
                $oldest = Wishlist::query()
                    ->where('user_id', $user->id)
                    ->orderBy('id')
                    ->first();
                $oldest?->delete();
            }

            Wishlist::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]);

            return true;
        }

        $ids = $this->ids();

        if (in_array($product->id, $ids, true)) {
            return false;
        }

        $limit = (int) config('storefront.discovery.wishlist_limit', 48);
        array_unshift($ids, $product->id);
        $ids = array_slice(array_values(array_unique($ids)), 0, max(1, $limit));

        Session::put(self::SESSION_KEY, $ids);

        return true;
    }

    public function remove(int|Product $product): bool
    {
        $id = $product instanceof Product ? $product->id : $product;
        $user = Auth::guard('web')->user();

        if ($user) {
            $deleted = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $id)
                ->delete();

            return $deleted > 0;
        }

        $ids = $this->ids();
        $filtered = array_values(array_filter($ids, fn (int $item): bool => $item !== $id));

        if (count($filtered) === count($ids)) {
            return false;
        }

        Session::put(self::SESSION_KEY, $filtered);

        return true;
    }

    public function toggle(Product $product): bool
    {
        if ($this->contains($product)) {
            $this->remove($product);

            return false;
        }

        $this->add($product);

        return true;
    }

    /**
     * Merge guest session wishlist into the authenticated user and clear session.
     */
    public function mergeGuestIntoUser(User $user): void
    {
        $guestIds = Session::get(self::SESSION_KEY, []);
        if (! is_array($guestIds) || $guestIds === []) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        $guestIds = array_values(array_unique(array_map('intval', $guestIds)));
        $limit = (int) config('storefront.discovery.wishlist_limit', 48);

        foreach (array_reverse($guestIds) as $productId) {
            $product = Product::query()->whereKey($productId)->where('is_active', true)->first();
            if (! $product) {
                continue;
            }

            $exists = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $count = Wishlist::query()->where('user_id', $user->id)->count();
            if ($count >= max(1, $limit)) {
                break;
            }

            Wishlist::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]);
        }

        Session::forget(self::SESSION_KEY);
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        $ids = $this->ids();

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->published()
            ->with(['primaryImage', 'prices', 'categories'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $product): int => array_search($product->id, $ids, true))
            ->values();

        $foundIds = $products->pluck('id')->all();
        $stale = array_values(array_diff($ids, $foundIds));

        if ($stale !== [] && ! Auth::guard('web')->check()) {
            Session::put(self::SESSION_KEY, $foundIds);
        }

        if ($stale !== [] && Auth::guard('web')->check()) {
            Wishlist::query()
                ->where('user_id', Auth::id())
                ->whereIn('product_id', $stale)
                ->delete();
        }

        return $this->pricing->attachResolvedPrices($products);
    }
}
