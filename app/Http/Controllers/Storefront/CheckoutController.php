<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Address;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Services\Commerce\CartManager;
use App\Services\Commerce\CartTotals;
use App\Services\Commerce\CheckoutService;
use App\Services\Commerce\ShippingResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly CartTotals $totals,
        private readonly ShippingResolver $shipping,
        private readonly CheckoutService $checkout,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (! config('commerce.guest_checkout') && ! Auth::guard('web')->check()) {
            return redirect()->route('login')->with('cart_status', 'Please sign in to checkout.');
        }

        $cart = $this->carts->current(false);
        $summary = $this->totals->summarize($cart, $request->query('shipping_method'));

        if ($summary['lines_count'] < 1) {
            return redirect()->route('cart')->with('cart_status', 'Add a gift before checkout.');
        }

        if ($summary['issues'] !== []) {
            return redirect()->route('cart')->withErrors(['cart' => $summary['issues'][0]]);
        }

        $shippingOptions = $this->shipping->options(
            countryId: $summary['country']['id'] ?? null,
            countryIso2: $summary['country']['iso2'],
            subtotal: $summary['subtotal'],
        );

        $user = Auth::guard('web')->user();
        $savedShipping = $user
            ? Address::query()->where('user_id', $user->id)->where('type', 'shipping')->where('is_default', true)->first()
            : null;

        $codAllowed = in_array(
            strtoupper($summary['country']['iso2']),
            array_map('strtoupper', config('commerce.cod_country_iso2', ['IN'])),
            true
        );

        return view('storefront.checkout.create', [
            'cart' => $cart,
            'summary' => $summary,
            'shippingOptions' => $shippingOptions,
            'savedShipping' => $savedShipping,
            'codAllowed' => $codAllowed,
            'idempotencyKey' => (string) Str::uuid(),
            'deliverySlots' => Schema::hasTable('delivery_slots')
                ? DeliverySlot::query()->active()->orderBy('sort_order')->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        if (! config('commerce.guest_checkout') && ! Auth::guard('web')->check()) {
            return redirect()->route('login');
        }

        $cart = $this->carts->current(false);

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart')->with('cart_status', 'Your cart is empty.');
        }

        $order = $this->checkout->place(
            cart: $cart->load(['items.product.prices', 'items.product.countryPrices.currency', 'coupon']),
            payload: $request->validated(),
            user: Auth::guard('web')->user(),
        );

        $request->session()->put('storefront.last_order_number', $order->order_number);

        if ($order->awaitsOnlinePayment()) {
            return redirect()
                ->route('checkout.pay', $order)
                ->with('cart_status', 'Order '.$order->order_number.' placed. Complete payment to confirm.');
        }

        return redirect()
            ->route('checkout.confirmation', $order)
            ->with('cart_status', 'Order '.$order->order_number.' placed.');
    }

    public function confirmation(Request $request, Order $order): View
    {
        $user = Auth::guard('web')->user();
        $allowed = false;

        if ($user && (int) $order->user_id === (int) $user->id) {
            $allowed = true;
        }

        if ($request->session()->get('storefront.last_order_number') === $order->order_number) {
            $allowed = true;
        }

        abort_unless($allowed, 404);

        $order->load('items');

        return view('storefront.checkout.confirmation', [
            'order' => $order,
        ]);
    }
}
