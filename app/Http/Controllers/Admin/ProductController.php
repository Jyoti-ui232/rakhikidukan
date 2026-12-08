<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductCountryAvailability;
use App\Models\ProductCountryPrice;
use App\Models\ProductImage;
use App\Services\Admin\ActivityLogger;
use App\Services\Admin\MediaUploader;
use App\Services\Commerce\ExchangeRateSuggester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['categories:id,name', 'primaryImage'])
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $query->search($request->string('q')->trim()->toString());
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('is_active', $request->string('status') === 'active');
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        return view('admin.products.create', $this->formData());
    }

    public function store(StoreProductRequest $request, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        $product = DB::transaction(function () use ($request, $uploader) {
            $product = Product::query()->create($this->productPayload($request->validated()));
            $product->categories()->sync($request->input('category_ids', []));
            $this->syncImages($product, $request, $uploader, creating: true);
            $this->syncCountryPrices($product, $request->input('country_prices', []));
            $this->syncAvailability($product, $request->input('availability', []));

            return $product;
        });

        $logger->log('created', 'products', $product, ['name' => $product->name, 'sku' => $product->sku]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Product created.');
    }

    public function edit(Product $product): View
    {
        $product->load([
            'categories:id,name',
            'images',
            'variants',
            'countryPrices.country',
            'countryPrices.currency',
            'countryAvailabilities',
        ]);

        return view('admin.products.edit', [
            'product' => $product,
            ...$this->formData(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $product, $uploader): void {
            $product->fill($this->productPayload($request->validated()))->save();
            $product->categories()->sync($request->input('category_ids', []));
            $this->syncImages($product, $request, $uploader, creating: false);
            $this->syncCountryPrices($product, $request->input('country_prices', []));
            $this->syncAvailability($product, $request->input('availability', []));
        });

        $logger->log('updated', 'products', $product, ['name' => $product->name, 'sku' => $product->sku]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Product updated.');
    }

    public function destroy(Product $product, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->withErrors(['product' => 'Products with order history cannot be hard-removed. Deactivate instead.']);
        }

        DB::transaction(function () use ($product, $uploader): void {
            foreach ($product->images as $image) {
                $uploader->delete($image->path);
            }
            $product->images()->delete();
            $product->variants()->delete();
            $product->delete();
        });

        $logger->log('deleted', 'products', null, ['name' => $product->name, 'sku' => $product->sku]);

        return redirect()->route('admin.products.index')->with('status', 'Product deleted.');
    }

    public function suggestPrice(Request $request, ExchangeRateSuggester $suggester): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'from_currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'to_currency_id' => ['required', 'integer', 'exists:currencies,id'],
        ]);

        $from = Currency::query()->findOrFail($data['from_currency_id']);
        $to = Currency::query()->findOrFail($data['to_currency_id']);
        $suggestion = $suggester->suggestAmount((string) $data['amount'], $from, $to);

        return response()->json([
            'suggestion' => $suggestion,
            'note' => 'Suggestion only. Manual country prices are never overwritten by exchange rates.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'countries' => Country::query()->with('defaultCurrency')->ordered()->get(),
            'currencies' => Currency::query()->ordered()->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function productPayload(array $validated): array
    {
        $specText = trim((string) ($validated['specification_text'] ?? ''));
        $specification = null;
        if ($specText !== '') {
            $specification = [];
            foreach (preg_split("/\r\n|\n|\r/", $specText) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if (str_contains($line, ':')) {
                    [$key, $value] = array_map('trim', explode(':', $line, 2));
                    $specification[$key] = $value;
                } else {
                    $specification[] = $line;
                }
            }
        }

        return [
            'name' => $validated['name'],
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['name']),
            'sku' => ($validated['sku'] ?? null) ?: null,
            'barcode' => $validated['barcode'] ?? null,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'specification' => $specification,
            'purchase_cost' => $validated['purchase_cost'] ?? null,
            'stock_qty' => array_key_exists('stock_qty', $validated) && $validated['stock_qty'] !== null && $validated['stock_qty'] !== ''
                ? (int) $validated['stock_qty']
                : null,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'is_bestseller' => (bool) ($validated['is_bestseller'] ?? false),
            'is_trending' => (bool) ($validated['is_trending'] ?? false),
            'is_new' => (bool) ($validated['is_new'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'gift_wrap_available' => (bool) ($validated['gift_wrap_available'] ?? false),
            'requires_shipping' => (bool) ($validated['requires_shipping'] ?? true),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'published_at' => $validated['published_at'] ?? null,
        ];
    }

    private function syncImages(Product $product, Request $request, MediaUploader $uploader, bool $creating): void
    {
        if (! $creating) {
            $deleteIds = array_map('intval', (array) $request->input('delete_image_ids', []));
            foreach ((array) $request->input('image_sort', []) as $imageId => $sort) {
                if (in_array((int) $imageId, $deleteIds, true)) {
                    continue;
                }
                $product->images()->whereKey($imageId)->update(['sort_order' => (int) $sort]);
            }

            foreach ($deleteIds as $imageId) {
                $image = $product->images()->whereKey($imageId)->first();
                if ($image) {
                    $uploader->delete($image->path);
                    $image->delete();
                }
            }

            if ($request->filled('primary_image_id')) {
                $product->images()->update(['is_primary' => false]);
                $product->images()
                    ->whereKey($request->integer('primary_image_id'))
                    ->update(['is_primary' => true]);
            }
        }

        $files = $request->file('images', []);
        if ($files === []) {
            return;
        }

        $sort = (int) $product->images()->max('sort_order');
        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $primaryIndex = $creating ? (int) $request->input('primary_image_index', 0) : null;

        foreach (array_values($files) as $index => $file) {
            if (! $file) {
                continue;
            }
            $sort++;
            $path = $uploader->store($file, 'products');
            $isPrimary = false;
            if ($creating && $primaryIndex !== null && $index === $primaryIndex) {
                $isPrimary = true;
            } elseif (! $hasPrimary && $index === 0) {
                $isPrimary = true;
            }

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'alt' => $product->name,
                'sort_order' => $sort,
                'is_primary' => $isPrimary,
            ]);

            if ($isPrimary) {
                $hasPrimary = true;
                $product->images()->where('path', '!=', $path)->update(['is_primary' => false]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncCountryPrices(Product $product, array $rows): void
    {
        $keptCountryIds = [];

        foreach ($rows as $row) {
            $countryId = (int) ($row['country_id'] ?? 0);
            $currencyId = (int) ($row['currency_id'] ?? 0);
            $regular = $row['regular_price'] ?? null;

            if ($countryId < 1 || $currencyId < 1 || $regular === null || $regular === '') {
                continue;
            }

            $keptCountryIds[] = $countryId;

            ProductCountryPrice::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'country_id' => $countryId,
                ],
                [
                    'currency_id' => $currencyId,
                    'regular_price' => $regular,
                    'sale_price' => ($row['sale_price'] ?? '') === '' ? null : $row['sale_price'],
                ]
            );
        }

        if ($rows !== []) {
            ProductCountryPrice::query()
                ->where('product_id', $product->id)
                ->when($keptCountryIds !== [], fn ($q) => $q->whereNotIn('country_id', $keptCountryIds))
                ->when($keptCountryIds === [], fn ($q) => $q)
                ->delete();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncAvailability(Product $product, array $rows): void
    {
        foreach ($rows as $row) {
            $countryId = (int) ($row['country_id'] ?? 0);
            if ($countryId < 1) {
                continue;
            }

            ProductCountryAvailability::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'country_id' => $countryId,
                ],
                [
                    'is_available' => (bool) ($row['is_available'] ?? false),
                ]
            );
        }
    }
}
