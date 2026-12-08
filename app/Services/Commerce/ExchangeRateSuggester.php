<?php

namespace App\Services\Commerce;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\ProductCountryPrice;

/**
 * Suggests converted amounts from exchange rates.
 * Never writes or overwrites product_country_prices.
 */
class ExchangeRateSuggester
{
    public function rate(Currency|int $from, Currency|int $to): ?string
    {
        $fromId = $from instanceof Currency ? $from->id : $from;
        $toId = $to instanceof Currency ? $to->id : $to;

        if ($fromId === $toId) {
            return '1.00000000';
        }

        $direct = ExchangeRate::query()
            ->where('from_currency_id', $fromId)
            ->where('to_currency_id', $toId)
            ->value('rate');

        if ($direct !== null) {
            return (string) $direct;
        }

        $inverse = ExchangeRate::query()
            ->where('from_currency_id', $toId)
            ->where('to_currency_id', $fromId)
            ->value('rate');

        if ($inverse === null || (float) $inverse == 0.0) {
            return null;
        }

        return number_format(1 / (float) $inverse, 8, '.', '');
    }

    /**
     * Suggest a selling amount for another currency. Admin helper only.
     *
     * @return array{amount: string, rate: string, from_code: string, to_code: string}|null
     */
    public function suggestAmount(string $amount, Currency $from, Currency $to): ?array
    {
        $rate = $this->rate($from, $to);

        if ($rate === null) {
            return null;
        }

        $converted = round((float) $amount * (float) $rate, $to->decimal_places);

        return [
            'amount' => number_format($converted, $to->decimal_places, '.', ''),
            'rate' => $rate,
            'from_code' => strtoupper($from->code),
            'to_code' => strtoupper($to->code),
        ];
    }

    /**
     * Suggest a country price from an existing manual price row.
     *
     * @return array{regular_price: string, sale_price: string|null, rate: string, currency_code: string}|null
     */
    public function suggestFromPrice(ProductCountryPrice $price, Currency $to): ?array
    {
        $from = $price->relationLoaded('currency')
            ? $price->currency
            : $price->currency()->first();

        if (! $from) {
            return null;
        }

        $regular = $this->suggestAmount((string) $price->regular_price, $from, $to);

        if ($regular === null) {
            return null;
        }

        $sale = null;
        if ($price->sale_price !== null) {
            $saleSuggestion = $this->suggestAmount((string) $price->sale_price, $from, $to);
            $sale = $saleSuggestion['amount'] ?? null;
        }

        return [
            'regular_price' => $regular['amount'],
            'sale_price' => $sale,
            'rate' => $regular['rate'],
            'currency_code' => $regular['to_code'],
        ];
    }
}
