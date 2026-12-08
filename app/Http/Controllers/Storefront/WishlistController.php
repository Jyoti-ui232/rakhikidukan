<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalogue\ProductPricing;
use App\Services\Storefront\WishlistStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(
        private readonly WishlistStore $wishlist,
        private readonly ProductPricing $pricing,
    ) {}

    public function index(): View
    {
        $products = $this->wishlist->products();

        return view('storefront.wishlist.index', [
            'products' => $products,
            'pricing' => $this->pricing,
            'count' => $products->count(),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $added = $this->wishlist->add($product);

        return back()->with(
            'wishlist_status',
            $added
                ? $product->name.' was saved to your wishlist.'
                : $product->name.' is already on your wishlist.'
        );
    }

    public function destroy(Product $product): RedirectResponse
    {
        $removed = $this->wishlist->remove($product);

        return back()->with(
            'wishlist_status',
            $removed
                ? $product->name.' was removed from your wishlist.'
                : 'That gift was not on your wishlist.'
        );
    }

    public function toggle(Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $saved = $this->wishlist->toggle($product);

        return back()->with(
            'wishlist_status',
            $saved
                ? $product->name.' was saved to your wishlist.'
                : $product->name.' was removed from your wishlist.'
        );
    }
}
