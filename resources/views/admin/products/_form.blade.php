@php
    $selectedCategories = old('category_ids', isset($product) ? $product->categories->pluck('id')->all() : []);
    $specText = old('specification_text');
    if ($specText === null && isset($product) && is_array($product->specification)) {
        $lines = [];
        foreach ($product->specification as $key => $value) {
            $lines[] = is_int($key) ? (string) $value : $key.': '.$value;
        }
        $specText = implode("\n", $lines);
    }
    $priceMap = isset($product) ? $product->countryPrices->keyBy('country_id') : collect();
    $availabilityMap = isset($product) ? $product->countryAvailabilities->keyBy('country_id') : collect();
@endphp

<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label">Name</label>
        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $product?->name ?? '') }}" required>
    </div>
    <div class="col-md-4">
        <label for="slug" class="form-label">Slug</label>
        <input id="slug" name="slug" type="text" class="form-control" value="{{ old('slug', $product?->slug ?? '') }}">
    </div>
    <div class="col-md-4">
        <label for="sku" class="form-label">SKU</label>
        <input id="sku" name="sku" type="text" class="form-control" value="{{ old('sku', $product?->sku ?? '') }}">
    </div>
    <div class="col-md-4">
        <label for="barcode" class="form-label">Barcode</label>
        <input id="barcode" name="barcode" type="text" class="form-control" value="{{ old('barcode', $product?->barcode ?? '') }}">
    </div>
    <div class="col-md-4">
        <label for="purchase_cost" class="form-label">Purchase cost</label>
        <input id="purchase_cost" name="purchase_cost" type="number" step="0.01" min="0" class="form-control" value="{{ old('purchase_cost', $product?->purchase_cost ?? '') }}">
    </div>
    <div class="col-12">
        <label for="short_description" class="form-label">Short description</label>
        <textarea id="short_description" name="short_description" rows="2" class="form-control">{{ old('short_description', $product?->short_description ?? '') }}</textarea>
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="5" class="form-control">{{ old('description', $product?->description ?? '') }}</textarea>
    </div>
    <div class="col-12">
        <label for="specification_text" class="form-label">Specifications <span class="text-secondary">(one per line, Key: Value)</span></label>
        <textarea id="specification_text" name="specification_text" rows="4" class="form-control">{{ $specText }}</textarea>
    </div>
    <div class="col-md-4">
        <label for="stock_qty" class="form-label">Stock qty <span class="text-secondary">(blank = unlimited)</span></label>
        <input id="stock_qty" name="stock_qty" type="number" min="0" class="form-control" value="{{ old('stock_qty', $product?->stock_qty ?? '') }}">
    </div>
    <div class="col-md-4">
        <label for="published_at" class="form-label">Published at</label>
        <input id="published_at" name="published_at" type="datetime-local" class="form-control" value="{{ old('published_at', isset($product) && $product->published_at ? $product->published_at->format('Y-m-d\\TH:i') : '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label d-block">Flags</label>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))><label class="form-check-label" for="is_active">Active</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" @checked(old('is_featured', $product?->is_featured ?? false))><label class="form-check-label" for="is_featured">Featured</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_bestseller" id="is_bestseller" value="1" @checked(old('is_bestseller', $product?->is_bestseller ?? false))><label class="form-check-label" for="is_bestseller">Bestseller</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_trending" id="is_trending" value="1" @checked(old('is_trending', $product?->is_trending ?? false))><label class="form-check-label" for="is_trending">Trending</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_new" id="is_new" value="1" @checked(old('is_new', $product?->is_new ?? false))><label class="form-check-label" for="is_new">New</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="gift_wrap_available" id="gift_wrap_available" value="1" @checked(old('gift_wrap_available', $product?->gift_wrap_available ?? false))><label class="form-check-label" for="gift_wrap_available">Gift wrap</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_shipping" id="requires_shipping" value="1" @checked(old('requires_shipping', $product?->requires_shipping ?? true))><label class="form-check-label" for="requires_shipping">Requires shipping</label></div>
    </div>
    <div class="col-md-6">
        <label for="meta_title" class="form-label">Meta title</label>
        <input id="meta_title" name="meta_title" type="text" class="form-control" value="{{ old('meta_title', $product?->meta_title ?? '') }}">
    </div>
    <div class="col-md-6">
        <label for="meta_description" class="form-label">Meta description</label>
        <input id="meta_description" name="meta_description" type="text" class="form-control" value="{{ old('meta_description', $product?->meta_description ?? '') }}">
    </div>
    <div class="col-12">
        <label class="form-label">Categories</label>
        <div class="row g-2">
            @foreach ($categories as $category)
                <div class="col-md-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="category_ids[]" id="cat_{{ $category->id }}" value="{{ $category->id }}" @checked(in_array($category->id, array_map('intval', $selectedCategories), true))>
                        <label class="form-check-label" for="cat_{{ $category->id }}">{{ $category->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="col-12">
        <label for="images" class="form-label">Images</label>
        <input id="images" name="images[]" type="file" accept="image/*" class="form-control" multiple>
        @isset($product)
            @if ($product->images->isNotEmpty())
                <div class="row g-3 mt-2">
                    @foreach ($product->images as $image)
                        <div class="col-md-3">
                            <img src="{{ asset($image->path) }}" alt="" class="img-fluid rounded border mb-2">
                            <label class="form-label" for="sort_{{ $image->id }}">Sort</label>
                            <input id="sort_{{ $image->id }}" name="image_sort[{{ $image->id }}]" type="number" min="0" max="9999" class="form-control form-control-sm mb-2" value="{{ old('image_sort.'.$image->id, $image->sort_order) }}">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="primary_image_id" id="primary_{{ $image->id }}" value="{{ $image->id }}" @checked($image->is_primary)>
                                <label class="form-check-label" for="primary_{{ $image->id }}">Primary</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="delete_image_ids[]" id="del_{{ $image->id }}" value="{{ $image->id }}">
                                <label class="form-check-label" for="del_{{ $image->id }}">Delete</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @else
            <input type="hidden" name="primary_image_index" value="0">
        @endisset
    </div>

    <div class="col-12">
        <hr>
        <h2 class="h5 fw-bold">Country prices &amp; availability</h2>
        <p class="small text-secondary">Manual prices only. Exchange-rate suggestions never overwrite saved prices.</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Country</th>
                        <th>Currency</th>
                        <th>Regular</th>
                        <th>Sale</th>
                        <th>Available</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($countries as $index => $country)
                        @php
                            $price = $priceMap->get($country->id);
                            $availability = $availabilityMap->get($country->id);
                            $currencyId = old("country_prices.$index.currency_id", $price->currency_id ?? $country->default_currency_id);
                        @endphp
                        <tr>
                            <td>
                                {{ $country->name }}
                                <input type="hidden" name="country_prices[{{ $index }}][country_id]" value="{{ $country->id }}">
                                <input type="hidden" name="availability[{{ $index }}][country_id]" value="{{ $country->id }}">
                            </td>
                            <td>
                                <select name="country_prices[{{ $index }}][currency_id]" class="form-select form-select-sm">
                                    @foreach ($currencies as $currency)
                                        <option value="{{ $currency->id }}" @selected((string) $currencyId === (string) $currency->id)>{{ $currency->code }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="country_prices[{{ $index }}][regular_price]" value="{{ old("country_prices.$index.regular_price", $price->regular_price ?? '') }}"></td>
                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="country_prices[{{ $index }}][sale_price]" value="{{ old("country_prices.$index.sale_price", $price->sale_price ?? '') }}"></td>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="availability[{{ $index }}][is_available]" value="1" @checked(old("availability.$index.is_available", $availability->is_available ?? ($country->iso2 === 'IN')))>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
