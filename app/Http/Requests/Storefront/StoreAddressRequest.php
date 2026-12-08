<?php

namespace App\Http\Requests\Storefront;

use App\Services\Storefront\StorefrontContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        $countryCodes = app(StorefrontContext::class)->countryCodes();

        return [
            'type' => ['required', 'string', Rule::in(['shipping', 'billing'])],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:32'],
            'country_iso2' => ['required', 'string', Rule::in($countryCodes)],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'country_iso2' => strtoupper((string) $this->input('country_iso2', '')),
            'is_default' => $this->boolean('is_default'),
        ]);
    }
}
