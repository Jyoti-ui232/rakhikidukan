@extends('layouts.admin')
@section('title', 'Blog')
@section('content')
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3 fw-bold mb-0">Blog</h1>
        @can('blogs.create')
            <a href="{{ route('admin.cms.blog.create') }}" class="btn btn-rkd-maroon btn-sm">New post</a>
        @endcan
    </div>

    <div class="rkd-surface p-3 mb-4">
        <h2 class="h6 fw-bold">Categories</h2>
        @forelse ($categories as $category)
            <div class="d-flex flex-wrap gap-2 align-items-center border-bottom py-2">
                @can('blogs.update')
                    <form method="POST" action="{{ route('admin.cms.blog.categories.update', $category) }}" class="d-flex gap-2 flex-grow-1">
                        @csrf
                        @method('PUT')
                        <input name="name" class="form-control form-control-sm" value="{{ $category->name }}" required>
                        <button class="btn btn-outline-secondary btn-sm" type="submit">Rename</button>
                    </form>
                @else
                    <span>{{ $category->name }}</span>
                @endcan
                @can('blogs.delete')
                    <form method="POST" action="{{ route('admin.cms.blog.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                    </form>
                @endcan
            </div>
        @empty
            <p class="mb-0 text-secondary">No blog categories yet.</p>
        @endforelse
        @can('blogs.create')
            <form method="POST" action="{{ route('admin.cms.blog.categories.store') }}" class="row g-2 align-items-end mt-3">
                @csrf
                <div class="col-md-4"><label class="form-label">New category</label><input name="name" class="form-control" required></div>
                <div class="col-md-2"><button class="btn btn-outline-secondary w-100" type="submit">Add</button></div>
            </form>
        @endcan
    </div>

    <div class="rkd-surface p-3">
        <table class="table mb-0">
            <thead><tr><th>Title</th><th>Category</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td>{{ $post->title }}</td>
                        <td>{{ $post->category?->name ?: '—' }}</td>
                        <td>{{ $post->is_published ? 'published' : 'draft' }}</td>
                        <td class="text-end">@can('blogs.update')<a href="{{ route('admin.cms.blog.edit', $post) }}" class="btn btn-sm btn-outline-secondary">Edit</a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-secondary">No posts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $posts->links() }}</div>
    </div>
@endsection
