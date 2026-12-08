<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Catalogue\CatalogueQuery;
use App\Services\Catalogue\ProductPricing;
use App\Services\Storefront\RecentlyViewedStore;
use App\Services\Storefront\WishlistStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly CatalogueQuery $catalogue,
        private readonly ProductPricing $pricing,
        private readonly RecentlyViewedStore $recentlyViewed,
        private readonly WishlistStore $wishlist,
    ) {}

    public function show(string $product): View
    {
        $model = $this->catalogue->findPublishedBySlug($product);
        abort_if($model === null, 404);

        $this->recentlyViewed->remember($model);

        $related = $this->catalogue->related($model, 4);
        $price = $this->pricing->format($model->resolved_price);
        $recent = $this->recentlyViewed->products($model->id, 4);
        $reviews = $model->approvedReviews()->with('user')->limit(20)->get();
        $avgRating = round((float) $model->approvedReviews()->avg('rating'), 1);
        $user = Auth::guard('web')->user();
        $userReview = $user
            ? Review::query()->where('product_id', $model->id)->where('user_id', $user->id)->first()
            : null;

        return view('storefront.products.show', [
            'product' => $model,
            'price' => $price,
            'related' => $related,
            'recent' => $recent,
            'pricing' => $this->pricing,
            'onWishlist' => $this->wishlist->contains($model),
            'reviews' => $reviews,
            'avgRating' => $avgRating,
            'userReview' => $userReview,
        ]);
    }
}
