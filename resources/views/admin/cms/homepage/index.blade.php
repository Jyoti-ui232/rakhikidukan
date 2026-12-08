@extends('layouts.admin')
@section('title', 'Homepage CMS')
@section('content')
    <div class="d-flex justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Homepage sections</h1>
            <p class="mb-0 text-secondary">Toggle/order CMS blocks. Hero banners are managed under Banners.</p>
        </div>
        <a href="{{ route('admin.cms.banners.index') }}" class="btn btn-outline-secondary btn-sm">Banners</a>
    </div>

    <div class="rkd-surface p-4 mb-4">
        @forelse ($sections as $section)
            <form method="POST" action="{{ route('admin.cms.homepage.update', $section) }}" class="border-bottom py-3">
                @csrf @method('PUT')
                <div class="row g-2">
                    <div class="col-md-2">
                        <select name="type" class="form-select form-select-sm">
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected($section->type === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><input name="title" class="form-control form-control-sm" value="{{ $section->title }}" placeholder="Title"></div>
                    <div class="col-md-2"><input name="sort_order" type="number" class="form-control form-control-sm" value="{{ $section->sort_order }}"></div>
                    <div class="col-md-2"><input name="country_iso2" class="form-control form-control-sm" value="{{ $section->country_iso2 }}" placeholder="ISO2"></div>
                    <div class="col-md-1 form-check mt-1"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($section->is_active)></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100" type="submit">Save</button></div>
                    <div class="col-12"><textarea name="config_json" rows="2" class="form-control form-control-sm" placeholder='{"limit":8}'>{{ $section->config ? json_encode($section->config) : '' }}</textarea></div>
                </div>
            </form>
        @empty
            <p class="text-secondary mb-0">No CMS sections yet — catalogue homepage flags still drive defaults.</p>
        @endforelse
    </div>

    @can('cms.create')
        <form method="POST" action="{{ route('admin.cms.homepage.store') }}" class="rkd-surface p-4 row g-2">
            @csrf
            <div class="col-md-3">
                <select name="type" class="form-select" required>
                    @foreach ($types as $type)
                        <option value="{{ $type }}">{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><input name="title" class="form-control" placeholder="Title"></div>
            <div class="col-md-2"><input name="sort_order" type="number" class="form-control" value="0"></div>
            <div class="col-md-2 form-check mt-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label">Active</label></div>
            <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Add</button></div>
            <div class="col-12"><textarea name="config_json" class="form-control" rows="2" placeholder='{"limit":8}'></textarea></div>
        </form>
    @endcan
@endsection
