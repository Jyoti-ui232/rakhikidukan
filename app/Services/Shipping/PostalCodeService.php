<?php

namespace App\Services\Shipping;

use App\Models\Country;
use App\Models\PostalCodeRule;
use Illuminate\Support\Facades\Schema;

class PostalCodeService
{
    /**
     * @return array{
     *   serviceable: bool,
     *   matched: bool,
     *   rule_id: int|null,
     *   extra_days: int|null,
     *   extra_fee: string|null,
     *   label: string|null,
     *   message: string
     * }
     */
    public function check(?int $countryId, string $postalCode): array
    {
        $postalCode = trim($postalCode);

        if ($postalCode === '' || $countryId === null || ! Schema::hasTable('postal_code_rules')) {
            return [
                'serviceable' => true,
                'matched' => false,
                'rule_id' => null,
                'extra_days' => null,
                'extra_fee' => null,
                'label' => null,
                'message' => 'No pincode rules configured — destination treated as serviceable.',
            ];
        }

        $rules = PostalCodeRule::query()
            ->active()
            ->where('country_id', $countryId)
            ->orderBy('id')
            ->get();

        if ($rules->isEmpty()) {
            return [
                'serviceable' => true,
                'matched' => false,
                'rule_id' => null,
                'extra_days' => null,
                'extra_fee' => null,
                'label' => null,
                'message' => 'No pincode rules for this country — treated as serviceable.',
            ];
        }

        foreach ($rules as $rule) {
            if (! $rule->matches($postalCode)) {
                continue;
            }

            return [
                'serviceable' => (bool) $rule->is_serviceable,
                'matched' => true,
                'rule_id' => $rule->id,
                'extra_days' => $rule->extra_days,
                'extra_fee' => $rule->extra_fee !== null
                    ? number_format((float) $rule->extra_fee, 2, '.', '')
                    : null,
                'label' => $rule->label,
                'message' => $rule->is_serviceable
                    ? 'Pincode is serviceable'.($rule->label ? ' ('.$rule->label.')' : '').'.'
                    : 'This pincode is not serviceable.',
            ];
        }

        // Explicit rules exist but none matched — treat as not covered.
        return [
            'serviceable' => false,
            'matched' => false,
            'rule_id' => null,
            'extra_days' => null,
            'extra_fee' => null,
            'label' => null,
            'message' => 'Pincode is outside configured serviceable ranges for this country.',
        ];
    }

    public function assertServiceable(?Country $country, string $postalCode): void
    {
        $result = $this->check($country?->id, $postalCode);
        if (! $result['serviceable']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'postal_code' => $result['message'],
            ]);
        }
    }
}
