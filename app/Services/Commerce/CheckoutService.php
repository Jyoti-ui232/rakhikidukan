<?php

namespace App\Services\Commerce;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CouponRedemption;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly CartTotals $totals,
        private readonly PaymentService $payments,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function place(Cart $cart, array $payload, ?User $user = null): Order
    {
        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Your cart is empty.',
            ]);
        }

        $shippingMethodCode = $payload['shipping_method'] ?? null;
        $summary = $this->totals->summarize($cart, $shippingMethodCode);

        if ($summary['lines_count'] < 1) {
            throw ValidationException::withMessages([
                'cart' => 'No purchasable items remain in your cart.',
            ]);
        }

        if ($summary['issues'] !== []) {
            throw ValidationException::withMessages([
                'cart' => $summary['issues'][0],
            ]);
        }

        [$deliverySlot, $deliverySlotFee] = $this->deliverySlotSelection($payload['delivery_slot_id'] ?? null);
        if ($deliverySlotFee > 0) {
            $summary['grand_total'] = number_format(((float) $summary['grand_total']) + $deliverySlotFee, 2, '.', '');
        }

        $this->totals->assertClientTotalsMatch($summary, $payload['expected_grand_total'] ?? null);

        $paymentMethod = (string) ($payload['payment_method'] ?? 'razorpay');
        if ($paymentMethod === 'pending_online') {
            $paymentMethod = 'razorpay';
        }
        $this->assertPaymentMethod($paymentMethod, $summary['country']['iso2']);

        $idempotencyKey = $payload['idempotency_key'] ?? null;

        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        $shippingSnapshot = $this->addressSnapshot($payload, 'shipping');
        $billingSame = (bool) ($payload['billing_same_as_shipping'] ?? true);
        $billingSnapshot = $billingSame
            ? $shippingSnapshot
            : $this->addressSnapshot($payload, 'billing');

        if ($user && ($payload['save_shipping_address'] ?? false)) {
            $this->persistAddress($user, $shippingSnapshot, 'shipping');
        }

        $order = DB::transaction(function () use (
            $cart,
            $payload,
            $user,
            $summary,
            $paymentMethod,
            $shippingSnapshot,
            $billingSnapshot,
            $idempotencyKey,
            $shippingMethodCode,
            $deliverySlot,
            $deliverySlotFee,
        ): Order {
            $orderAttributes = [
                'order_number' => $this->nextOrderNumber(),
                'user_id' => $user?->id,
                'guest_email' => $user?->email ?: ($payload['email'] ?? $shippingSnapshot['email'] ?? null),
                'status' => 'placed',
                'payment_status' => $paymentMethod === 'cod' ? 'pending' : 'awaiting_payment',
                'payment_method' => $paymentMethod,
                'country_id' => $summary['country']['id'] ?? null,
                'country_iso2' => $summary['country']['iso2'],
                'country_name' => $summary['country']['name'],
                'currency_code' => $summary['currency_code'],
                'currency_symbol' => $summary['currency_symbol'],
                'exchange_rate_used' => $summary['exchange_rate_used'],
                'subtotal' => $summary['subtotal'],
                'discount' => $summary['discount'],
                'shipping' => $summary['shipping'],
                'tax' => $summary['tax'],
                'gift_wrap_total' => $summary['gift_wrap_total'],
                'grand_total' => $summary['grand_total'],
                'coupon_code' => $summary['coupon_code'],
                'shipping_method_code' => $summary['shipping_code'] ?? $shippingMethodCode,
                'shipping_method_label' => $summary['shipping_label'],
                'shipping_source' => $summary['shipping_source'],
                'tax_label' => $summary['tax_label'],
                'tax_source' => $summary['tax_source'],
                'billing_snapshot' => $billingSnapshot,
                'shipping_snapshot' => $shippingSnapshot,
                'gift_message' => $payload['order_gift_message'] ?? null,
                'delivery_date' => $payload['delivery_date'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'idempotency_key' => is_string($idempotencyKey) && $idempotencyKey !== '' ? $idempotencyKey : null,
                'placed_at' => now(),
            ];

            if (Schema::hasColumn('orders', 'delivery_slot_id')) {
                $orderAttributes['delivery_slot_id'] = $deliverySlot?->id;
                $orderAttributes['delivery_slot_label'] = $deliverySlot?->label();
                $orderAttributes['delivery_slot_fee'] = number_format($deliverySlotFee, 2, '.', '');
            }

            $order = Order::query()->create($orderAttributes);

            foreach ($summary['items'] as $line) {
                /** @var \App\Models\Product $product */
                $product = $line['product'];
                /** @var \App\Models\CartItem $cartItem */
                $cartItem = $line['item'];
                $variantId = $cartItem->variant_id;

                if ($this->inventory->tablesReady()) {
                    $variant = $this->inventory->resolveVariant($product, $variantId);
                    $variantId = $variant->id;
                }

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'tax' => '0.00',
                    'discount' => '0.00',
                    'total' => $line['line_total'],
                    'gift_wrap' => $line['gift_wrap'],
                    'gift_message' => $line['gift_message'],
                    'options' => [
                        'gift_wrap_label' => $summary['gift_wrap_label'],
                    ],
                ]);

                $this->applyOrderInventory($order, $product, (int) $line['qty'], $variantId, $paymentMethod);
            }

            if ($cart->coupon) {
                if (! $cart->coupon->canBeUsedBy($user?->id, $order->customerEmail())) {
                    throw ValidationException::withMessages([
                        'code' => 'This coupon can no longer be used for your account.',
                    ]);
                }

                $cart->coupon->increment('times_used');
                CouponRedemption::query()->create([
                    'coupon_id' => $cart->coupon->id,
                    'order_id' => $order->id,
                    'user_id' => $user?->id,
                    'email' => $order->customerEmail(),
                ]);
            }

            $this->carts->clear($cart);

            return $order->fresh(['items', 'user']);
        });

        if ($paymentMethod === 'cod') {
            $this->payments->recordCodPaymentPlaceholder($order);
        }

        $this->payments->sendOrderPlacedMail($order);

        return $order;
    }

    /**
     * @return array{0: ?DeliverySlot, 1: float}
     */
    private function deliverySlotSelection(mixed $id): array
    {
        if (! Schema::hasTable('delivery_slots') || ! Schema::hasColumn('orders', 'delivery_slot_id')) {
            return [null, 0.0];
        }

        if ($id === null || $id === '') {
            return [null, 0.0];
        }

        $slot = DeliverySlot::query()->active()->whereKey($id)->first();
        if (! $slot) {
            throw ValidationException::withMessages([
                'delivery_slot_id' => 'Choose an active delivery slot.',
            ]);
        }

        return [$slot, (float) $slot->extra_charge];
    }

    private function applyOrderInventory(
        Order $order,
        \App\Models\Product $product,
        int $qty,
        ?int $variantId,
        string $paymentMethod,
    ): void {
        if (! $this->inventory->tablesReady()) {
            if ($product->stock_qty !== null) {
                $product->decrement('stock_qty', $qty);
            }

            return;
        }

        $variant = $this->inventory->resolveVariant($product, $variantId);
        $hasBalance = \App\Models\InventoryBalance::query()
            ->where('warehouse_id', $this->inventory->defaultWarehouse()->id)
            ->where('variant_id', $variant->id)
            ->exists();

        if (! $hasBalance) {
            // No ledger yet: null stock_qty remains unlimited / untracked.
            if ($product->stock_qty === null) {
                return;
            }

            $this->inventory->ensureBalance($product, $variant->id, null, (int) $product->stock_qty);
        }

        $meta = [
            'reason' => 'Order '.$order->order_number,
            'reference' => $order,
            'notes' => 'checkout',
        ];

        if ($paymentMethod === 'cod') {
            $this->inventory->commitSale($product, $qty, $meta, $variant->id, null, false);

            return;
        }

        // Online / awaiting payment: reserve until paid (PaymentService commits).
        $this->inventory->reserve($product, $qty, $meta, $variant->id);
    }

    private function assertPaymentMethod(string $method, string $countryIso2): void
    {
        $allowed = ['razorpay', 'pending_online'];
        $codCountries = array_map('strtoupper', config('commerce.cod_country_iso2', ['IN']));

        if (in_array(strtoupper($countryIso2), $codCountries, true)) {
            $allowed[] = 'cod';
        }

        if (! in_array($method, $allowed, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'That payment method is not available for this destination.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function addressSnapshot(array $payload, string $prefix): array
    {
        $map = [
            'first_name' => $payload[$prefix.'_first_name'] ?? null,
            'last_name' => $payload[$prefix.'_last_name'] ?? null,
            'phone' => $payload[$prefix.'_phone'] ?? null,
            'email' => $payload[$prefix.'_email'] ?? ($payload['email'] ?? null),
            'line1' => $payload[$prefix.'_line1'] ?? null,
            'line2' => $payload[$prefix.'_line2'] ?? null,
            'city' => $payload[$prefix.'_city'] ?? null,
            'state' => $payload[$prefix.'_state'] ?? null,
            'postal_code' => $payload[$prefix.'_postal_code'] ?? null,
            'country_iso2' => strtoupper((string) ($payload[$prefix.'_country_iso2'] ?? '')),
        ];

        foreach (['first_name', 'last_name', 'line1', 'city', 'postal_code', 'country_iso2'] as $required) {
            if (! filled($map[$required])) {
                throw ValidationException::withMessages([
                    $prefix.'_'.$required => 'This field is required.',
                ]);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function persistAddress(User $user, array $snapshot, string $type): void
    {
        Address::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'type' => $type,
                'is_default' => true,
            ],
            [
                'first_name' => $snapshot['first_name'],
                'last_name' => $snapshot['last_name'],
                'phone' => $snapshot['phone'],
                'email' => $snapshot['email'],
                'line1' => $snapshot['line1'],
                'line2' => $snapshot['line2'],
                'city' => $snapshot['city'],
                'state' => $snapshot['state'],
                'postal_code' => $snapshot['postal_code'],
                'country_iso2' => $snapshot['country_iso2'],
                'is_default' => true,
            ]
        );
    }

    private function nextOrderNumber(): string
    {
        do {
            $number = 'RKD-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
