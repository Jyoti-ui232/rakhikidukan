@extends('layouts.admin')
@section('title', 'Menus')
@section('content')
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3 fw-bold mb-0">Menus</h1>
        <a href="{{ route('admin.cms.banners.index') }}" class="btn btn-outline-secondary btn-sm">CMS home</a>
    </div>

    <p class="text-secondary">The storefront navbar reads the menu whose location is <code>header</code>. Parents with child links open as dropdowns. A parent with no children is a single link. Footer links use location <code>footer</code>.</p>

    @can('cms.create')
        <form method="POST" action="{{ route('admin.cms.menus.store') }}" class="rkd-surface p-3 mb-4 row g-2 align-items-end">
            @csrf
            <div class="col-md-4"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Location</label><input name="location" class="form-control" placeholder="header or footer" required></div>
            <div class="col-md-2 form-check ms-2">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="new-menu-active" checked>
                <label class="form-check-label" for="new-menu-active">Active</label>
            </div>
            <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Create menu</button></div>
        </form>
    @endcan

    @foreach ($menus as $menu)
        <div class="rkd-surface p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0">{{ $menu->name }} <span class="small text-secondary">({{ $menu->location }})</span></h2>
                <span class="badge {{ $menu->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $menu->is_active ? 'Active' : 'Inactive' }}</span>
            </div>

            @can('cms.update')
                <form method="POST" action="{{ route('admin.cms.menus.update', $menu) }}" class="row g-2 align-items-end mb-4">
                    @csrf
                    @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label" for="menu-name-{{ $menu->id }}">Name</label>
                        <input id="menu-name-{{ $menu->id }}" name="name" class="form-control form-control-sm" value="{{ $menu->name }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="menu-location-{{ $menu->id }}">Location</label>
                        <input id="menu-location-{{ $menu->id }}" name="location" class="form-control form-control-sm" value="{{ $menu->location }}" required>
                    </div>
                    <div class="col-md-2 form-check ms-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="menu-active-{{ $menu->id }}" @checked($menu->is_active)>
                        <label class="form-check-label" for="menu-active-{{ $menu->id }}">Active</label>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100" type="submit">Save menu</button></div>
                </form>
            @endcan

            @forelse ($menu->allItems as $item)
                <div class="border-bottom py-3">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <strong>{{ $item->parent_id ? '— '.$item->label : $item->label }}</strong>
                        <span class="small text-secondary">{{ $item->is_active ? 'Shown' : 'Hidden' }} · order {{ $item->sort_order }}</span>
                    </div>
                    @can('cms.update')
                        <form method="POST" action="{{ route('admin.cms.menus.items.update', [$menu, $item]) }}" class="row g-2 align-items-end">
                            @csrf
                            @method('PUT')
                            <div class="col-md-3">
                                <label class="form-label" for="label-{{ $item->id }}">Label</label>
                                <input id="label-{{ $item->id }}" name="label" class="form-control form-control-sm" value="{{ $item->label }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="url-{{ $item->id }}">URL</label>
                                <input id="url-{{ $item->id }}" name="url" class="form-control form-control-sm" value="{{ $item->url }}" placeholder="/pages/about">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="route-{{ $item->id }}">Route</label>
                                <input id="route-{{ $item->id }}" name="route_name" class="form-control form-control-sm" value="{{ $item->route_name }}" placeholder="categories.show">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="param-{{ $item->id }}">Route param</label>
                                <input id="param-{{ $item->id }}" name="route_param" class="form-control form-control-sm" value="{{ $item->route_param }}" placeholder="slug">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="parent-{{ $item->id }}">Parent</label>
                                <select id="parent-{{ $item->id }}" name="parent_id" class="form-select form-select-sm">
                                    <option value="">None</option>
                                    @foreach ($menu->allItems->whereNull('parent_id')->where('id', '!=', $item->id) as $parent)
                                        <option value="{{ $parent->id }}" @selected($item->parent_id === $parent->id)>{{ $parent->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="sort-{{ $item->id }}">Order</label>
                                <input id="sort-{{ $item->id }}" name="sort_order" type="number" min="0" class="form-control form-control-sm" value="{{ $item->sort_order }}">
                            </div>
                            <div class="col-md-2 form-check ms-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active-{{ $item->id }}" @checked($item->is_active)>
                                <label class="form-check-label" for="active-{{ $item->id }}">Active</label>
                            </div>
                            <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100" type="submit">Save item</button></div>
                            @can('cms.delete')
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-outline-danger w-100" type="submit" form="delete-item-{{ $item->id }}">Remove</button>
                                </div>
                            @endcan
                        </form>
                    @else
                        <p class="small mb-0">{{ $item->label }} → {{ $item->resolvedUrl() }}</p>
                    @endcan
                    @can('cms.delete')
                        <form id="delete-item-{{ $item->id }}" method="POST" action="{{ route('admin.cms.menus.items.destroy', [$menu, $item]) }}" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endcan
                </div>
            @empty
                <p class="text-secondary">No items.</p>
            @endforelse

            @can('cms.create')
                <form method="POST" action="{{ route('admin.cms.menus.items.store', $menu) }}" class="row g-2 align-items-end mt-3">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label">New label</label>
                        <input name="label" class="form-control form-control-sm" placeholder="Label" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">URL</label>
                        <input name="url" class="form-control form-control-sm" placeholder="/pages/about">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Route</label>
                        <input name="route_name" class="form-control form-control-sm" placeholder="route name optional">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Parent</label>
                        <select name="parent_id" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach ($menu->allItems->whereNull('parent_id') as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Order</label>
                        <input name="sort_order" type="number" min="0" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-md-2 form-check ms-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="new-item-active-{{ $menu->id }}" checked>
                        <label class="form-check-label" for="new-item-active-{{ $menu->id }}">Active</label>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100" type="submit">Add item</button></div>
                </form>
            @endcan
        </div>
    @endforeach
@endsection
