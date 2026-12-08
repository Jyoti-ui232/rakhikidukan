<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToCartRequest;
use App\Http\Requests\Storefront\ApplyCouponRequest;
use App\Http\Requests\Storefront\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Services\Catalogue\CatalogueQuery;
use App\Services\Commerce\CartManager;
use App\Services\Commerce\CartTotals;
use App\Services\Commerce\ShippingResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly CartTotals $totals,
        private readonly ShippingResolver $shipping,
        private readonly CatalogueQuery $catalogue,
    ) {}

    public function index(): View
    {
        $cart = $this->carts->current(false);
        $summary = $this->totals->summarize($cart);
        $shippingOptions = $this->shipping->options(
            countryId: $summary['country']['id'] ?? null,
            countryIso2: $summary['country']['iso2'],
            subtotal: $summary['subtotal'],
        );

        return view('storefront.cart.index', [
            'cart' => $cart,
            'summary' => $summary,
            'shippingOptions' => $shippingOptions,
        ]);
    }

    public function store(AddToCartRequest $request, string $product): RedirectResponse
    {
        $model = $this->catalogue->findPublishedBySlug($product);
        abort_if($model === null, 404);

        $this->carts->add(
            product: $model,
            qty: (int) ($request->validated('qty') ?? 1),
            giftMessage: $request->validated('gift_message'),
            giftWrap: (bool) ($request->validated('gift_wrap') ?? false),
        );

        return redirect()
            ->route('cart')
            ->with('cart_status', $model->name.' was added to your cart.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): RedirectResponse
    {
        $this->assertOwnsItem($item);

        $qty = (int) $request->validated('qty');

        if ($qty < 1) {
            $this->carts->remove($item);

            return redirect()->route('cart')->with('cart_status', 'Item removed from your cart.');
        }

        $this->carts->updateQty($item, $qty);

        if ($request->has('gift_message') || $request->has('gift_wrap')) {
            $this->carts->updateOptions(
                $item->fresh(),
                $request->validated('gift_message') ?? $item->gift_message,
                $request->has('gift_wrap') ? (bool) $request->validated('gift_wrap') : null,
            );
        }

        return redirect()->route('cart')->with('cart_status', 'Cart updated.');
    }

    public function destroy(CartItem $item): RedirectResponse
    {
        $this->assertOwnsItem($item);
        $this->carts->remove($item);

        return redirect()->route('cart')->with('cart_status', 'Item removed from your cart.');
    }

    public function applyCoupon(ApplyCouponRequest $request): RedirectResponse
    {
        $this->carts->applyCoupon($request->validated('code'));

        return redirect()->route('cart')->with('cart_status', 'Coupon applied.');
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->carts->clearCoupon();

        return redirect()->route('cart')->with('cart_status', 'Coupon removed.');
    }

    private function assertOwnsItem(CartItem $item): void
    {
        $cart = $this->carts->current(false);
        abort_if($cart === null || (int) $item->cart_id !== (int) $cart->id, 404);
    }
}
