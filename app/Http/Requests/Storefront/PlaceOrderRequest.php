<?php

namespace App\Http\Requests\Storefront;

use App\Services\Storefront\StorefrontContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $context = app(StorefrontContext::class);
        $countryCodes = $context->countryCodes();
        $guestCheckout = (bool) config('commerce.guest_checkout', true);
        $requiresEmail = ! $this->user('web');

        if ($requiresEmail && ! $guestCheckout) {
            // Still validate email; controller will redirect guests away earlier.
        }

        $billingSame = $this->boolean('billing_same_as_shipping', true);

        $rules = [
            'email' => [$requiresEmail ? 'required' : 'nullable', 'email', 'max:255'],
            'shipping_first_name' => ['required', 'string', 'max:100'],
            'shipping_last_name' => ['required', 'string', 'max:100'],
            'shipping_phone' => ['required', 'string', 'max:32'],
            'shipping_email' => ['nullable', 'email', 'max:255'],
            'shipping_line1' => ['required', 'string', 'max:255'],
            'shipping_line2' => ['nullable', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:120'],
            'shipping_state' => ['nullable', 'string', 'max:120'],
            'shipping_postal_code' => ['required', 'string', 'max:32'],
            'shipping_country_iso2' => ['required', 'string', Rule::in($countryCodes)],
            'billing_same_as_shipping' => ['sometimes', 'boolean'],
            'shipping_method' => ['nullable', 'string', 'max:64'],
            'payment_method' => ['required', 'string', Rule::in(['cod', 'razorpay', 'pending_online'])],
            'order_gift_message' => ['nullable', 'string', 'max:1000'],
            'delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'delivery_slot_id' => Schema::hasTable('delivery_slots')
                ? ['nullable', 'integer', Rule::exists('delivery_slots', 'id')->where(fn ($query) => $query->where('is_active', true))]
                : ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'expected_grand_total' => ['required', 'numeric', 'min:0'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'save_shipping_address' => ['sometimes', 'boolean'],
            'accept_terms' => ['accepted'],
        ];

        if (! $billingSame) {
            $rules = array_merge($rules, [
                'billing_first_name' => ['required', 'string', 'max:100'],
                'billing_last_name' => ['required', 'string', 'max:100'],
                'billing_phone' => ['nullable', 'string', 'max:32'],
                'billing_email' => ['nullable', 'email', 'max:255'],
                'billing_line1' => ['required', 'string', 'max:255'],
                'billing_line2' => ['nullable', 'string', 'max:255'],
                'billing_city' => ['required', 'string', 'max:120'],
                'billing_state' => ['nullable', 'string', 'max:120'],
                'billing_postal_code' => ['required', 'string', 'max:32'],
                'billing_country_iso2' => ['required', 'string', Rule::in($countryCodes)],
            ]);
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'billing_same_as_shipping' => $this->boolean('billing_same_as_shipping', true),
            'save_shipping_address' => $this->boolean('save_shipping_address'),
            'shipping_country_iso2' => strtoupper((string) $this->input('shipping_country_iso2', '')),
            'billing_country_iso2' => strtoupper((string) $this->input('billing_country_iso2', '')),
        ]);
    }

    public function messages(): array
    {
        return [
            'accept_terms.accepted' => 'Please confirm the order details before placing it.',
            'expected_grand_total.required' => 'Order total is required for verification.',
        ];
    }
}
