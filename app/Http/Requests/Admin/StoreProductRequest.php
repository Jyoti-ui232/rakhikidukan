<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('products.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'unique:products,slug'],
            'sku' => ['nullable', 'string', 'max:64', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'specification_text' => ['nullable', 'string'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_bestseller' => ['sometimes', 'boolean'],
            'is_trending' => ['sometimes', 'boolean'],
            'is_new' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'gift_wrap_available' => ['sometimes', 'boolean'],
            'requires_shipping' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'published_at' => ['nullable', 'date'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'primary_image_index' => ['nullable', 'integer', 'min:0'],
            'country_prices' => ['nullable', 'array'],
            'country_prices.*.country_id' => ['required_with:country_prices', 'integer', 'exists:countries,id'],
            'country_prices.*.currency_id' => ['required_with:country_prices', 'integer', 'exists:currencies,id'],
            'country_prices.*.regular_price' => ['nullable', 'numeric', 'min:0'],
            'country_prices.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'availability' => ['nullable', 'array'],
            'availability.*.country_id' => ['required_with:availability', 'integer', 'exists:countries,id'],
            'availability.*.is_available' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'is_bestseller' => $this->boolean('is_bestseller'),
            'is_trending' => $this->boolean('is_trending'),
            'is_new' => $this->boolean('is_new'),
            'is_active' => $this->boolean('is_active'),
            'gift_wrap_available' => $this->boolean('gift_wrap_available'),
            'requires_shipping' => $this->boolean('requires_shipping', true),
        ]);
    }
}
