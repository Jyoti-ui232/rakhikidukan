@extends('layouts.admin')

@section('title', 'Banners')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Homepage banners</h1>
            <p class="mb-0 text-secondary">Desktop + mobile images, CTA, sort, active flag.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.cms.pages.index') }}" class="btn btn-outline-secondary btn-sm">Pages</a>
            <a href="{{ route('admin.cms.menus.index') }}" class="btn btn-outline-secondary btn-sm">Menus</a>
            <a href="{{ route('admin.cms.homepage.index') }}" class="btn btn-outline-secondary btn-sm">Homepage sections</a>
            @can('cms.create')
                <a href="{{ route('admin.cms.banners.create') }}" class="btn btn-rkd-maroon btn-sm">New banner</a>
            @endcan
        </div>
    </div>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Sort</th>
                        <th>Title</th>
                        <th>CTA</th>
                        <th>Country</th>
                        <th>Active</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($banners as $banner)
                        <tr>
                            <td>{{ $banner->sort_order }}</td>
                            <td>
                                <div class="fw-semibold">{{ $banner->title }}</div>
                                <div class="small text-secondary">{{ $banner->subtitle }}</div>
                            </td>
                            <td class="small">{{ $banner->button_text ?: 'Shop gifts' }} → {{ $banner->url ?: '/' }}</td>
                            <td>{{ $banner->country_iso2 ?: 'All' }}</td>
                            <td>{{ $banner->is_active ? 'yes' : 'no' }}</td>
                            <td class="text-end">
                                @can('cms.update')
                                    <a href="{{ route('admin.cms.banners.edit', $banner) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No banners yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $banners->links() }}</div>
    </div>
@endsection
