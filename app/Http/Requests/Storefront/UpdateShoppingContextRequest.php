<?php

namespace App\Http\Requests\Storefront;

use App\Services\Storefront\StorefrontContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShoppingContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $context = app(StorefrontContext::class);

        return [
            'country' => ['required', 'string', Rule::in($context->countryCodes())],
            'currency' => ['required', 'string', Rule::in($context->currencyCodes())],
        ];
    }

    public function messages(): array
    {
        return [
            'country.in' => 'That destination is not available yet.',
            'currency.in' => 'That currency is not available yet.',
        ];
    }
}
