<?php

namespace App\Services\Commerce;

use App\Models\TaxRate;
use Illuminate\Support\Facades\Schema;

class TaxResolver
{
    /**
     * Resolve tax from admin tax_rates when present. Never invents a rate.
     * If none configured, returns explicit config placeholder zero.
     *
     * @return array{amount: string, label: string, source: string, rate_percent: string|null}
     */
    public function resolve(?int $countryId, string $countryIso2, string $taxable): array
    {
        $placeholder = [
            'amount' => number_format((float) config('commerce.tax.placeholder_amount', 0), 2, '.', ''),
            'label' => (string) config(
                'commerce.tax.placeholder_label',
                'Tax (rate not configured — charged as 0.00 until admin rates are set)'
            ),
            'source' => 'placeholder_zero',
            'rate_percent' => null,
        ];

        if (! Schema::hasTable('tax_rates') || $countryId === null) {
            return $placeholder;
        }

        $rates = TaxRate::query()
            ->active()
            ->where('country_id', $countryId)
            ->orderBy('name')
            ->get();

        if ($rates->isEmpty()) {
            return $placeholder;
        }

        $total = 0.0;
        $labels = [];
        $percents = [];

        foreach ($rates as $rate) {
            $total += (float) $rate->amountFor($taxable);
            $labels[] = $rate->name.' ('.$rate->rate_percent.'%)';
            $percents[] = (string) $rate->rate_percent;
        }

        return [
            'amount' => number_format($total, 2, '.', ''),
            'label' => implode(' + ', $labels),
            'source' => 'tax_rates',
            'rate_percent' => implode(',', $percents),
        ];
    }
}
