@csrf
<div class="mb-3">
    <label class="form-label">Title</label>
    <input name="title" class="form-control" value="{{ old('title', $banner->title ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Subtitle</label>
    <input name="subtitle" class="form-control" value="{{ old('subtitle', $banner->subtitle ?? '') }}">
</div>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Button text</label>
        <input name="button_text" class="form-control" value="{{ old('button_text', $banner->button_text ?? 'Shop gifts') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Button link</label>
        <input name="url" class="form-control" value="{{ old('url', $banner->url ?? '') }}" placeholder="/catalogue">
    </div>
</div>
<div class="row g-3 mt-1">
    <div class="col-md-6">
        <label class="form-label">Desktop image</label>
        <input type="file" name="desktop_image_file" class="form-control" accept="image/*">
        @if (! empty($banner?->desktop_image))
            <div class="small text-secondary mt-1">Current: {{ $banner->desktop_image }}</div>
        @endif
        <input type="hidden" name="desktop_image" value="{{ old('desktop_image', $banner->desktop_image ?? '') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Mobile image</label>
        <input type="file" name="mobile_image_file" class="form-control" accept="image/*">
        @if (! empty($banner?->mobile_image))
            <div class="small text-secondary mt-1">Current: {{ $banner->mobile_image }}</div>
        @endif
        <input type="hidden" name="mobile_image" value="{{ old('mobile_image', $banner->mobile_image ?? '') }}">
    </div>
</div>
<div class="row g-3 mt-1">
    <div class="col-md-3">
        <label class="form-label">Country ISO2</label>
        <input name="country_iso2" class="form-control" maxlength="2" value="{{ old('country_iso2', $banner->country_iso2 ?? '') }}" placeholder="IN or blank">
    </div>
    <div class="col-md-3">
        <label class="form-label">Sort</label>
        <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', $banner->sort_order ?? 0) }}">
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $banner->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>
