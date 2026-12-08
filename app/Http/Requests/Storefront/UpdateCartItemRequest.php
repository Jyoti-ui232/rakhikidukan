<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qty' => ['required', 'integer', 'min:0', 'max:99'],
            'gift_message' => ['nullable', 'string', 'max:500'],
            'gift_wrap' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('gift_wrap')) {
            $this->merge([
                'gift_wrap' => filter_var($this->input('gift_wrap'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }
    }
}
