<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductCountryPrice;
use App\Models\ProductPrice;
use App\Services\Catalogue\ProductPricing;
use App\Services\Inventory\InventoryService;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartTotals
{
    public function __construct(
        private readonly StorefrontContext $context,
        private readonly ProductPricing $pricing,
        private readonly ShippingResolver $shipping,
        private readonly TaxResolver $tax,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * Server-side cart summary. Never trusts client-submitted money fields.
     * Line money uses published country/manual prices (not invented conversion).
     *
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     currency_code: string,
     *     currency_symbol: string,
     *     decimal_places: int,
     *     exchange_rate_used: string|null,
     *     subtotal: string,
     *     discount: string,
     *     shipping: string,
     *     shipping_label: string,
     *     shipping_code: string|null,
     *     shipping_source: string,
     *     tax: string,
     *     tax_label: string,
     *     tax_source: string,
     *     gift_wrap_total: string,
     *     gift_wrap_label: string,
     *     gift_wrap_unit: string,
     *     grand_total: string,
     *     coupon_code: string|null,
     *     country: array<string, mixed>,
     *     lines_count: int,
     *     qty_count: int,
     *     issues: array<int, string>
     * }
     */
    public function summarize(?Cart $cart, ?string $shippingMethodCode = null, bool $ignoreCoupon = false): array
    {
        $country = $this->context->selectedCountry();
        $issues = [];
        $lines = collect();
        $giftWrapQty = 0;
        $exchangeRateUsed = null;
        $currencyCode = (string) config('commerce.default_currency.code');
        $currencySymbol = (string) config('commerce.default_currency.symbol');
        $decimals = (int) config('commerce.default_currency.decimal_places', 2);

        if ($cart) {
            foreach ($cart->items as $item) {
                $product = $item->product;

                if (! $product instanceof Product || ! $product->is_active) {
                    $issues[] = 'A cart item is no longer available and was skipped.';
                    continue;
                }

                $priceModel = $this->pricing->forProduct($product);

                if (! $priceModel) {
                    $issues[] = $product->name.' has no published price for '.$country['name'].'.';
                    continue;
                }

                $unit = (float) $priceModel->effectiveAmount();
                $lineTotal = $unit * (int) $item->qty;

                if ($priceModel instanceof ProductCountryPrice && $priceModel->currency) {
                    $currencyCode = strtoupper($priceModel->currency->code);
                    $currencySymbol = $priceModel->currency->symbol;
                    $decimals = (int) $priceModel->currency->decimal_places;
                } elseif ($priceModel instanceof ProductPrice) {
                    $currencyCode = strtoupper($priceModel->currency_code);
                    $currencySymbol = $this->symbolForCode($currencyCode) ?? $currencySymbol;
                }

                $formatted = $this->pricing->format($priceModel);
                if ($formatted && ! empty($formatted['converted']) && ! empty($formatted['exchange_rate_used'])) {
                    $exchangeRateUsed = (string) $formatted['exchange_rate_used'];
                }

                if ($item->gift_wrap && $product->gift_wrap_available) {
                    $giftWrapQty += (int) $item->qty;
                }

                $available = $this->inventory->tablesReady()
                    ? $this->inventory->availableQty($product, $item->variant_id)
                    : $product->stock_qty;

                if ($available !== null && (int) $available < (int) $item->qty) {
                    $issues[] = $product->name.' only has '.$available.' in stock.';
                }

                $lines->push([
                    'item' => $item,
                    'product' => $product,
                    'qty' => (int) $item->qty,
                    'unit_price' => number_format($unit, 2, '.', ''),
                    'line_total' => number_format($lineTotal, 2, '.', ''),
                    'gift_wrap' => (bool) ($item->gift_wrap && $product->gift_wrap_available),
                    'gift_message' => $item->gift_message,
                    'display' => $formatted,
                ]);
            }
        }

        $subtotal = $lines->sum(fn (array $line): float => (float) $line['line_total']);
        $subtotalStr = number_format($subtotal, 2, '.', '');

        $discount = '0.00';
        $couponCode = null;

        if (! $ignoreCoupon && $cart?->coupon) {
            if ($cart->coupon->isUsable()) {
                $discount = $cart->coupon->discountForSubtotal($subtotalStr);
                $couponCode = $cart->coupon->code;
            } else {
                $issues[] = 'The applied coupon is no longer valid.';
            }
        }

        $giftWrapFee = $this->giftWrapUnitFee();
        $giftWrapTotal = number_format($giftWrapQty * (float) $giftWrapFee['amount'], 2, '.', '');

        $shipping = $this->shipping->resolve(
            countryId: $this->context->selectedCountryId(),
            countryIso2: $country['iso2'],
            subtotal: $subtotalStr,
            methodCode: $shippingMethodCode,
        );

        $taxable = max(0, $subtotal - (float) $discount + (float) $giftWrapTotal);
        $tax = $this->tax->resolve(
            countryId: $this->context->selectedCountryId(),
            countryIso2: $country['iso2'],
            taxable: number_format($taxable, 2, '.', ''),
        );

        $grand = max(
            0,
            $subtotal
            - (float) $discount
            + (float) $shipping['amount']
            + (float) $tax['amount']
            + (float) $giftWrapTotal
        );

        return [
            'items' => $lines,
            'currency_code' => $currencyCode,
            'currency_symbol' => $currencySymbol,
            'decimal_places' => $decimals,
            'exchange_rate_used' => $exchangeRateUsed,
            'subtotal' => $subtotalStr,
            'discount' => number_format((float) $discount, 2, '.', ''),
            'shipping' => $shipping['amount'],
            'shipping_label' => $shipping['label'],
            'shipping_code' => $shipping['code'],
            'shipping_source' => $shipping['source'],
            'tax' => $tax['amount'],
            'tax_label' => $tax['label'],
            'tax_source' => $tax['source'],
            'gift_wrap_total' => $giftWrapTotal,
            'gift_wrap_label' => $giftWrapFee['label'],
            'gift_wrap_unit' => $giftWrapFee['amount'],
            'grand_total' => number_format($grand, 2, '.', ''),
            'coupon_code' => $couponCode,
            'country' => $country,
            'lines_count' => $lines->count(),
            'qty_count' => (int) $lines->sum('qty'),
            'issues' => $issues,
        ];
    }

    /**
     * @param  array{grand_total: string}  $summary
     */
    public function assertClientTotalsMatch(array $summary, ?string $clientGrandTotal): void
    {
        if ($clientGrandTotal === null || $clientGrandTotal === '') {
            return;
        }

        $expected = number_format((float) $summary['grand_total'], 2, '.', '');
        $provided = number_format((float) $clientGrandTotal, 2, '.', '');

        if ($expected !== $provided) {
            throw ValidationException::withMessages([
                'grand_total' => 'Cart totals changed. Please review your order and try again.',
            ]);
        }
    }

    /**
     * @return array{amount: string, label: string}
     */
    private function giftWrapUnitFee(): array
    {
        $configured = config('commerce.gift_wrap.fee');

        if ($configured === null) {
            return [
                'amount' => '0.00',
                'label' => (string) config(
                    'commerce.gift_wrap.placeholder_label',
                    'Gift wrap (fee not configured — 0.00 placeholder)'
                ),
            ];
        }

        return [
            'amount' => number_format((float) $configured, 2, '.', ''),
            'label' => (string) config('commerce.gift_wrap.label', 'Gift wrap'),
        ];
    }

    private function symbolForCode(string $code): ?string
    {
        foreach ($this->context->currencies() as $currency) {
            if (strtoupper($currency['code']) === strtoupper($code)) {
                return $currency['symbol'];
            }
        }

        return null;
    }
}
