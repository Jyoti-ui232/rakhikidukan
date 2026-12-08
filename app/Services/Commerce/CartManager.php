<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalogue\ProductPricing;
use App\Services\Inventory\InventoryService;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartManager
{
    public const SESSION_TOKEN_KEY = 'storefront.cart_token';

    public function __construct(
        private readonly StorefrontContext $context,
        private readonly ProductPricing $pricing,
        private readonly CartTotals $totals,
        private readonly InventoryService $inventory,
    ) {}

    public function current(bool $create = true): ?Cart
    {
        if (! Schema::hasTable('carts')) {
            return null;
        }

        $user = Auth::guard('web')->user();
        $token = $this->cartToken($create);

        if ($user) {
            $cart = Cart::query()
                ->with(['items.product.primaryImage', 'items.product.prices', 'items.product.countryPrices.currency', 'coupon'])
                ->where('user_id', $user->id)
                ->first();

            if ($cart || ! $create) {
                return $cart;
            }

            return Cart::query()->create([
                'user_id' => $user->id,
                'session_id' => $token,
                'country_id' => $this->context->selectedCountryId(),
                'currency_id' => $this->selectedCurrencyId(),
            ]);
        }

        if ($token === null) {
            return null;
        }

        $cart = Cart::query()
            ->with(['items.product.primaryImage', 'items.product.prices', 'items.product.countryPrices.currency', 'coupon'])
            ->whereNull('user_id')
            ->where('session_id', $token)
            ->first();

        if ($cart || ! $create) {
            return $cart;
        }

        return Cart::query()->create([
            'user_id' => null,
            'session_id' => $token,
            'country_id' => $this->context->selectedCountryId(),
            'currency_id' => $this->selectedCurrencyId(),
        ]);
    }

    public function cartToken(bool $create = true): ?string
    {
        $token = Session::get(self::SESSION_TOKEN_KEY);

        if (is_string($token) && $token !== '') {
            return $token;
        }

        if (! $create) {
            return null;
        }

        $token = (string) Str::uuid();
        Session::put(self::SESSION_TOKEN_KEY, $token);

        return $token;
    }

    public function itemCount(?Cart $cart = null): int
    {
        $cart ??= $this->current(false);

        if (! $cart) {
            return 0;
        }

        return (int) $cart->items->sum('qty');
    }

    public function add(Product $product, int $qty = 1, ?string $giftMessage = null, bool $giftWrap = false): CartItem
    {
        $qty = max(1, $qty);
        $this->assertPurchasable($product, $qty);

        $cart = $this->current(true);
        abort_if($cart === null, 503, 'Cart tables are not ready.');

        $this->syncContext($cart);

        $item = $cart->items()->where('product_id', $product->id)->first();
        $newQty = ($item?->qty ?? 0) + $qty;
        $this->assertStock($product, $newQty);

        $unit = $this->resolvedUnitPrice($product);

        if ($item) {
            $item->update([
                'qty' => $newQty,
                'gift_message' => $giftMessage ?? $item->gift_message,
                'gift_wrap' => $giftWrap || $item->gift_wrap,
                'unit_price_snapshot' => $unit,
            ]);
        } else {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'qty' => $newQty,
                'gift_message' => $giftMessage,
                'gift_wrap' => $giftWrap && $product->gift_wrap_available,
                'unit_price_snapshot' => $unit,
            ]);
        }

        return $item->fresh(['product']);
    }

    public function updateQty(CartItem $item, int $qty): CartItem
    {
        if ($qty < 1) {
            $item->delete();

            return $item;
        }

        $product = $item->product;
        abort_if($product === null, 404);
        $this->assertPurchasable($product, $qty, allowExisting: true);
        $this->assertStock($product, $qty);

        $item->update([
            'qty' => $qty,
            'unit_price_snapshot' => $this->resolvedUnitPrice($product),
        ]);

        return $item->fresh(['product']);
    }

    public function updateOptions(CartItem $item, ?string $giftMessage, ?bool $giftWrap): CartItem
    {
        $product = $item->product;
        $wrap = $giftWrap ?? $item->gift_wrap;

        if ($wrap && $product && ! $product->gift_wrap_available) {
            throw ValidationException::withMessages([
                'gift_wrap' => 'Gift wrap is not available for this product.',
            ]);
        }

        $item->update([
            'gift_message' => $giftMessage,
            'gift_wrap' => (bool) $wrap,
        ]);

        return $item->fresh(['product']);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function applyCoupon(string $code): Cart
    {
        $cart = $this->current(true);
        abort_if($cart === null, 503);

        $coupon = Coupon::query()
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->first();

        if (! $coupon || ! $coupon->isUsable()) {
            throw ValidationException::withMessages([
                'code' => 'That coupon is not available.',
            ]);
        }

        $user = Auth::guard('web')->user();
        $email = $user?->email;

        if ($coupon->usage_per_customer !== null && ! $user) {
            throw ValidationException::withMessages([
                'code' => 'Sign in to use this coupon.',
            ]);
        }

        if (! $coupon->canBeUsedBy($user?->id, $email)) {
            throw ValidationException::withMessages([
                'code' => 'You have already used this coupon the maximum number of times.',
            ]);
        }

        $summary = $this->totals->summarize($cart, ignoreCoupon: true);
        $discount = $coupon->discountForSubtotal($summary['subtotal']);

        if ((float) $discount <= 0) {
            throw ValidationException::withMessages([
                'code' => 'This coupon does not apply to the current cart total.',
            ]);
        }

        $cart->update(['coupon_id' => $coupon->id]);

        return $cart->fresh(['items.product', 'coupon']);
    }

    public function clearCoupon(?Cart $cart = null): Cart
    {
        $cart ??= $this->current(true);
        abort_if($cart === null, 503);
        $cart->update(['coupon_id' => null]);

        return $cart->fresh(['items.product', 'coupon']);
    }

    public function clear(?Cart $cart = null): void
    {
        $cart ??= $this->current(false);

        if (! $cart) {
            return;
        }

        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    public function mergeGuestCartIntoUser(User $user, ?string $guestToken = null): void
    {
        if (! Schema::hasTable('carts')) {
            return;
        }

        $guestToken ??= $this->cartToken(false);

        if ($guestToken === null) {
            return;
        }

        DB::transaction(function () use ($user, $guestToken): void {
            $guest = Cart::query()
                ->with('items')
                ->whereNull('user_id')
                ->where('session_id', $guestToken)
                ->first();

            $userCart = Cart::query()
                ->with('items')
                ->where('user_id', $user->id)
                ->first();

            if (! $guest) {
                return;
            }

            if (! $userCart) {
                $guest->update([
                    'user_id' => $user->id,
                    'session_id' => $this->cartToken(true),
                ]);

                return;
            }

            foreach ($guest->items as $guestItem) {
                $existing = $userCart->items->firstWhere('product_id', $guestItem->product_id);

                if ($existing) {
                    $existing->update([
                        'qty' => $existing->qty + $guestItem->qty,
                        'gift_wrap' => $existing->gift_wrap || $guestItem->gift_wrap,
                        'gift_message' => $existing->gift_message ?: $guestItem->gift_message,
                    ]);
                    $guestItem->delete();
                } else {
                    $guestItem->update(['cart_id' => $userCart->id]);
                }
            }

            if ($guest->coupon_id && ! $userCart->coupon_id) {
                $userCart->update(['coupon_id' => $guest->coupon_id]);
            }

            $guest->delete();
        });
    }

    public function syncContext(?Cart $cart = null): void
    {
        $cart ??= $this->current(false);

        if (! $cart) {
            return;
        }

        $cart->update([
            'country_id' => $this->context->selectedCountryId(),
            'currency_id' => $this->selectedCurrencyId(),
        ]);
    }

    private function selectedCurrencyId(): ?int
    {
        $currency = $this->context->selectedCurrency();

        return isset($currency['id']) ? (int) $currency['id'] : null;
    }

    private function resolvedUnitPrice(Product $product): string
    {
        $price = $this->pricing->forProduct($product);

        if (! $price) {
            throw ValidationException::withMessages([
                'product' => 'A price for the selected destination is not published yet.',
            ]);
        }

        return number_format((float) $price->effectiveAmount(), 2, '.', '');
    }

    private function assertPurchasable(Product $product, int $qty, bool $allowExisting = false): void
    {
        if (! $product->is_active) {
            throw ValidationException::withMessages([
                'product' => 'This gift is not available.',
            ]);
        }

        $countryId = $this->context->selectedCountryId();

        if ($countryId !== null) {
            $availability = $product->countryAvailabilities()
                ->where('country_id', $countryId)
                ->first();

            if ($availability && ! $availability->is_available) {
                throw ValidationException::withMessages([
                    'product' => 'This gift is not available for the selected destination.',
                ]);
            }
        }

        if (! $this->pricing->forProduct($product)) {
            throw ValidationException::withMessages([
                'product' => 'A price for the selected destination is not published yet.',
            ]);
        }

        if (! $allowExisting) {
            $this->assertStock($product, $qty);
        }
    }

    private function assertStock(Product $product, int $qty, ?int $variantId = null): void
    {
        $available = $this->inventory->tablesReady()
            ? $this->inventory->availableQty($product, $variantId)
            : $product->stock_qty;

        if ($available === null) {
            return;
        }

        if ((int) $available < $qty) {
            throw ValidationException::withMessages([
                'qty' => 'Only '.$available.' left in stock for this gift.',
            ]);
        }
    }
}
