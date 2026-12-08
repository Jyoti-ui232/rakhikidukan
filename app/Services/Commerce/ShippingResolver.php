<?php

namespace App\Services\Commerce;

use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Services\Shipping\PostalCodeService;
use Illuminate\Support\Facades\Schema;

class ShippingResolver
{
    public function __construct(
        private readonly PostalCodeService $postalCodes,
    ) {}

    /**
     * Resolve shipping from admin rates when present. Never invents a fee.
     * If no matching rate exists, returns explicit config placeholder zero.
     *
     * @return array{amount: string, label: string, code: string|null, source: string, estimate_min_days: int|null, estimate_max_days: int|null, free_shipping: bool, postal?: array<string, mixed>|null}
     */
    public function resolve(
        ?int $countryId,
        string $countryIso2,
        string $subtotal,
        ?string $methodCode = null,
        ?string $postalCode = null,
    ): array {
        $placeholder = [
            'amount' => number_format((float) config('commerce.shipping.placeholder_amount', 0), 2, '.', ''),
            'label' => (string) config(
                'commerce.shipping.placeholder_label',
                'Shipping (rate not configured — charged as 0.00 until admin rates are set)'
            ),
            'code' => 'placeholder_zero',
            'source' => 'placeholder_zero',
            'estimate_min_days' => null,
            'estimate_max_days' => null,
            'free_shipping' => false,
            'postal' => null,
        ];

        $postalResult = null;
        if ($postalCode !== null && $postalCode !== '') {
            $postalResult = $this->postalCodes->check($countryId, $postalCode);
            if (! $postalResult['serviceable']) {
                return array_merge($placeholder, [
                    'amount' => number_format(0, 2, '.', ''),
                    'label' => 'Not serviceable for this pincode',
                    'code' => 'not_serviceable',
                    'source' => 'postal_code_rules',
                    'postal' => $postalResult,
                ]);
            }
        }

        if (! Schema::hasTable('shipping_rates') || ! Schema::hasTable('shipping_methods') || $countryId === null) {
            return array_merge($placeholder, ['postal' => $postalResult]);
        }

        $zoneIds = [];
        if (Schema::hasTable('shipping_zones') && Schema::hasTable('shipping_zone_country')) {
            $zoneIds = ShippingZone::query()
                ->active()
                ->whereHas('countries', fn ($q) => $q->where('countries.id', $countryId))
                ->pluck('id')
                ->all();
        }

        $methods = ShippingMethod::query()->active()->ordered()->with(['rates' => function ($query) use ($countryId, $zoneIds): void {
            $query->active()->where(function ($inner) use ($countryId, $zoneIds): void {
                $inner->where('country_id', $countryId);
                if ($zoneIds !== []) {
                    $inner->orWhereIn('shipping_zone_id', $zoneIds);
                }
            });
        }])->get();

        if ($methods->isEmpty()) {
            return array_merge($placeholder, ['postal' => $postalResult]);
        }

        $method = null;

        if ($methodCode) {
            $method = $methods->first(
                fn (ShippingMethod $row): bool => $row->code === $methodCode
            );
        }

        $method ??= $methods->first(function (ShippingMethod $row): bool {
            return $row->rates->isNotEmpty();
        });

        if (! $method || $method->rates->isEmpty()) {
            return array_merge($placeholder, [
                'code' => $method?->code ?? 'placeholder_zero',
                'label' => $method
                    ? $method->name.' (no rate for destination — 0.00 placeholder)'
                    : $placeholder['label'],
                'postal' => $postalResult,
            ]);
        }

        /** @var ShippingRate|null $rate */
        $rate = $method->rates->first(function (ShippingRate $row) use ($subtotal): bool {
            $sub = (float) $subtotal;

            if ($row->min_order !== null && $sub < (float) $row->min_order) {
                return false;
            }

            if ($row->max_order !== null && $sub > (float) $row->max_order) {
                return false;
            }

            return true;
        }) ?? $method->rates->first();

        if (! $rate) {
            return array_merge($placeholder, [
                'code' => $method->code,
                'label' => $method->name.' (no matching rate — 0.00 placeholder)',
                'postal' => $postalResult,
            ]);
        }

        $amount = $rate->priceForSubtotal($subtotal);
        $free = (float) $amount === 0.0
            && $rate->free_over_amount !== null
            && (float) $subtotal >= (float) $rate->free_over_amount;

        $extraFee = 0.0;
        $extraDays = 0;
        if ($postalResult && $postalResult['serviceable'] && $postalResult['matched']) {
            $extraFee = (float) ($postalResult['extra_fee'] ?? 0);
            $extraDays = (int) ($postalResult['extra_days'] ?? 0);
            if ($extraFee > 0 && ! $free) {
                $amount = number_format((float) $amount + $extraFee, 2, '.', '');
            }
        }

        $minDays = $rate->estimate_min_days !== null ? $rate->estimate_min_days + $extraDays : null;
        $maxDays = $rate->estimate_max_days !== null ? $rate->estimate_max_days + $extraDays : null;

        return [
            'amount' => $amount,
            'label' => $free ? $method->name.' (free shipping)' : $method->name,
            'code' => $method->code,
            'source' => 'shipping_rates',
            'estimate_min_days' => $minDays,
            'estimate_max_days' => $maxDays,
            'free_shipping' => $free,
            'postal' => $postalResult,
        ];
    }

    /**
     * @return array<int, array{code: string, name: string, amount: string, source: string, label: string}>
     */
    public function options(?int $countryId, string $countryIso2, string $subtotal): array
    {
        if (! Schema::hasTable('shipping_methods')) {
            $resolved = $this->resolve($countryId, $countryIso2, $subtotal);

            return [[
                'code' => (string) $resolved['code'],
                'name' => $resolved['label'],
                'amount' => $resolved['amount'],
                'source' => $resolved['source'],
                'label' => $resolved['label'],
            ]];
        }

        $methods = ShippingMethod::query()->active()->ordered()->get();

        if ($methods->isEmpty()) {
            $resolved = $this->resolve($countryId, $countryIso2, $subtotal);

            return [[
                'code' => (string) $resolved['code'],
                'name' => $resolved['label'],
                'amount' => $resolved['amount'],
                'source' => $resolved['source'],
                'label' => $resolved['label'],
            ]];
        }

        $options = [];

        foreach ($methods as $method) {
            $resolved = $this->resolve($countryId, $countryIso2, $subtotal, $method->code);
            $options[] = [
                'code' => (string) $resolved['code'],
                'name' => $method->name,
                'amount' => $resolved['amount'],
                'source' => $resolved['source'],
                'label' => $resolved['label'],
            ];
        }

        return $options;
    }
}
