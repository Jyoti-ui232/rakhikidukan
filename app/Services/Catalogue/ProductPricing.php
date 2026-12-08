<?php

namespace App\Services\Catalogue;

use App\Models\Product;
use App\Models\ProductCountryPrice;
use App\Models\ProductPrice;
use App\Services\Commerce\ExchangeRateSuggester;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Support\Collection;

class ProductPricing
{
    public function __construct(
        private readonly StorefrontContext $context,
        private readonly ExchangeRateSuggester $suggester,
    ) {}

    public function forProduct(Product $product): ProductCountryPrice|ProductPrice|null
    {
        $countryId = $this->context->selectedCountryId();
        $iso2 = $this->context->selectedCountry()['iso2'];

        if ($countryId !== null) {
            $countryPrices = $product->relationLoaded('countryPrices')
                ? $product->countryPrices
                : $product->countryPrices()->with('currency')->get();

            $match = $countryPrices->first(
                fn (ProductCountryPrice $price): bool => (int) $price->country_id === $countryId
            );

            if ($match) {
                if (! $match->relationLoaded('currency')) {
                    $match->load('currency');
                }

                return $match;
            }
        }

        $prices = $product->relationLoaded('prices')
            ? $product->prices
            : $product->prices()->get();

        return $prices->first(
            fn (ProductPrice $price): bool => strtoupper($price->country_iso2) === $iso2
        );
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    public function attachResolvedPrices(Collection $products): Collection
    {
        $countryId = $this->context->selectedCountryId();
        $iso2 = $this->context->selectedCountry()['iso2'];

        return $products->each(function (Product $product) use ($countryId, $iso2): void {
            $price = null;

            if ($countryId !== null && $product->relationLoaded('countryPrices')) {
                $price = $product->countryPrices->first(
                    fn (ProductCountryPrice $row): bool => (int) $row->country_id === $countryId
                );
            }

            if (! $price && $product->relationLoaded('prices')) {
                $price = $product->prices->first(
                    fn (ProductPrice $row): bool => strtoupper($row->country_iso2) === $iso2
                );
            }

            if (! $price) {
                $price = $this->forProduct($product);
            }

            if ($price instanceof ProductCountryPrice && ! $price->relationLoaded('currency')) {
                $price->load('currency');
            }

            $product->setAttribute('resolved_price', $price);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function format(ProductCountryPrice|ProductPrice|null $price): ?array
    {
        if (! $price) {
            return null;
        }

        $displayCurrency = $this->context->selectedCurrency();
        $priceCurrencyCode = $price instanceof ProductCountryPrice
            ? strtoupper((string) ($price->currency?->code ?? $displayCurrency['code']))
            : strtoupper((string) $price->currency_code);

        $priceSymbol = $price instanceof ProductCountryPrice
            ? (string) ($price->currency?->symbol ?? $displayCurrency['symbol'])
            : $displayCurrency['symbol'];

        $decimals = $price instanceof ProductCountryPrice
            ? (int) ($price->currency?->decimal_places ?? ($displayCurrency['decimal_places'] ?? 2))
            : (int) ($displayCurrency['decimal_places'] ?? config('commerce.default_currency.decimal_places', 2));

        $amount = $price->effectiveAmount();
        $regular = (string) $price->regular_price;
        $symbol = $priceSymbol;
        $code = $priceCurrencyCode;
        $converted = false;
        $rateUsed = null;

        if (
            $price instanceof ProductCountryPrice
            && isset($displayCurrency['id'], $price->currency_id)
            && (int) $displayCurrency['id'] !== (int) $price->currency_id
            && $price->currency
        ) {
            $displayModel = \App\Models\Currency::query()->find($displayCurrency['id']);
            if ($displayModel) {
                $suggestion = $this->suggester->suggestAmount($amount, $price->currency, $displayModel);
                $regularSuggestion = $this->suggester->suggestAmount($regular, $price->currency, $displayModel);

                if ($suggestion && $regularSuggestion) {
                    $amount = $suggestion['amount'];
                    $regular = $regularSuggestion['amount'];
                    $symbol = $displayModel->symbol;
                    $code = strtoupper($displayModel->code);
                    $decimals = (int) $displayModel->decimal_places;
                    $converted = true;
                    $rateUsed = $suggestion['rate'];
                }
            }
        }

        return [
            'currency_code' => $code,
            'symbol' => $symbol,
            'amount' => $amount,
            'regular' => $regular,
            'on_sale' => $price->isOnSale(),
            'display' => $symbol.number_format((float) $amount, $decimals),
            'regular_display' => $symbol.number_format((float) $regular, $decimals),
            'converted' => $converted,
            'exchange_rate_used' => $rateUsed,
            'source_currency_code' => $priceCurrencyCode,
        ];
    }
}
