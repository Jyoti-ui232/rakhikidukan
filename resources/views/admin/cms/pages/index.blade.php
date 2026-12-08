@extends('layouts.admin')

@section('title', 'CMS pages')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold mb-0">CMS pages</h1>
        @can('cms.create')
            <a href="{{ route('admin.cms.pages.create') }}" class="btn btn-rkd-maroon btn-sm">New page</a>
        @endcan
    </div>
    <div class="rkd-surface p-3">
        <table class="table mb-0">
            <thead><tr><th>Title</th><th>Slug</th><th>Published</th><th></th></tr></thead>
            <tbody>
                @forelse ($pages as $page)
                    <tr>
                        <td>{{ $page->title }}</td>
                        <td class="small">{{ $page->slug }}</td>
                        <td>{{ $page->is_published ? 'yes' : 'draft' }}</td>
                        <td class="text-end">
                            @can('cms.update')
                                <a href="{{ route('admin.cms.pages.edit', $page) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-secondary">No pages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $pages->links() }}</div>
    </div>
@endsection
