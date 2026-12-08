<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogueAttribute;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    public function create(Product $product): View
    {
        return view('admin.products.variants.create', [
            'product' => $product,
            'attributes' => CatalogueAttribute::query()->with('values')->active()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, Product $product, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request, $product);
        $options = $this->optionsFromRequest($request);

        if ($data['is_default']) {
            $product->variants()->update(['is_default' => false]);
        }

        $variant = $product->variants()->create([
            ...$data,
            'options' => $options,
        ]);

        $logger->log('created', 'products', $variant, ['product_id' => $product->id, 'sku' => $variant->sku]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Variant created.');
    }

    public function edit(Product $product, ProductVariant $variant): View
    {
        abort_unless($variant->product_id === $product->id, 404);

        return view('admin.products.variants.edit', [
            'product' => $product,
            'variant' => $variant,
            'attributes' => CatalogueAttribute::query()->with('values')->active()->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Product $product, ProductVariant $variant, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        $data = $this->validated($request, $product, $variant);
        $options = $this->optionsFromRequest($request);

        if ($data['is_default']) {
            $product->variants()->whereKeyNot($variant->id)->update(['is_default' => false]);
        }

        $variant->fill([
            ...$data,
            'options' => $options,
        ])->save();

        $logger->log('updated', 'products', $variant, ['product_id' => $product->id, 'sku' => $variant->sku]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Variant updated.');
    }

    public function destroy(Product $product, ProductVariant $variant, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        $snapshot = ['name' => $variant->name, 'sku' => $variant->sku, 'product_id' => $product->id];
        $variant->delete();
        $logger->log('deleted', 'products', null, $snapshot);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Variant deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Product $product, ?ProductVariant $variant = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sku' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('product_variants', 'sku')->ignore($variant?->id),
            ],
            'barcode' => ['nullable', 'string', 'max:64'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'option_values' => ['nullable', 'array'],
            'option_values.*' => ['nullable', 'string', 'max:120'],
        ]);

        return [
            'name' => $data['name'],
            'sku' => $data['sku'] ?: null,
            'barcode' => $data['barcode'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function optionsFromRequest(Request $request): array
    {
        $options = [];
        foreach ($request->input('option_values', []) as $attributeSlug => $value) {
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            $options[(string) $attributeSlug] = $value;
        }

        return $options;
    }
}
