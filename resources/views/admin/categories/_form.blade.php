<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Name</label>
        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $category?->name ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label for="slug" class="form-label">Slug</label>
        <input id="slug" name="slug" type="text" class="form-control" value="{{ old('slug', $category?->slug ?? '') }}">
    </div>
    <div class="col-md-6">
        <label for="parent_id" class="form-label">Parent</label>
        <select id="parent_id" name="parent_id" class="form-select">
            <option value="">None</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category?->parent_id ?? '') === (string) $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label for="group_key" class="form-label">Group</label>
        @php
            $groupOptions = \App\Models\Category::GROUPS;
            $currentGroup = (string) old('group_key', $category?->group_key ?? '');
        @endphp
        <select id="group_key" name="group_key" class="form-select">
            <option value="">General catalogue</option>
            @foreach ($groupOptions as $key => $label)
                <option value="{{ $key }}" @selected($currentGroup === $key)>{{ $label }}</option>
            @endforeach
            @if ($currentGroup !== '' && ! array_key_exists($currentGroup, $groupOptions))
                <option value="{{ $currentGroup }}" selected>{{ $currentGroup }}</option>
            @endif
        </select>
        <div class="form-text">Occasions use “Occasions (by relation)”. Festival collections use “Festivals”.</div>
    </div>
    <div class="col-md-3">
        <label for="sort_order" class="form-label">Sort</label>
        <input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $category?->sort_order ?? 0) }}">
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="3" class="form-control">{{ old('description', $category?->description ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label for="meta_title" class="form-label">Meta title</label>
        <input id="meta_title" name="meta_title" type="text" class="form-control" value="{{ old('meta_title', $category?->meta_title ?? '') }}">
    </div>
    <div class="col-md-6">
        <label for="meta_description" class="form-label">Meta description</label>
        <input id="meta_description" name="meta_description" type="text" class="form-control" value="{{ old('meta_description', $category?->meta_description ?? '') }}">
    </div>
    <div class="col-md-6">
        <label for="image" class="form-label">Image</label>
        <input id="image" name="image" type="file" accept="image/*" class="form-control">
        @isset($category)
            @if ($category->image)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1">
                    <label class="form-check-label" for="remove_image">Remove current image</label>
                </div>
                <img src="{{ asset($category->image) }}" alt="" class="img-thumbnail mt-2" width="120">
            @endif
        @endisset
    </div>
    <div class="col-md-6">
        <label for="banner" class="form-label">Banner</label>
        <input id="banner" name="banner" type="file" accept="image/*" class="form-control">
        @isset($category)
            @if ($category->banner)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_banner" id="remove_banner" value="1">
                    <label class="form-check-label" for="remove_banner">Remove current banner</label>
                </div>
            @endif
        @endisset
    </div>
    <div class="col-md-6">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $category?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" @checked(old('is_featured', $category?->is_featured ?? false))>
            <label class="form-check-label" for="is_featured">Featured</label>
        </div>
    </div>
</div>
