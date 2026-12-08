@extends('layouts.admin')
@section('title', 'Edit blog post')
@section('content')
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3 fw-bold mb-0">Edit blog post</h1>
        @can('blogs.delete')
            <form method="POST" action="{{ route('admin.cms.blog.destroy', $post) }}" onsubmit="return confirm('Delete?');">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Delete</button></form>
        @endcan
    </div>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.cms.blog.update', $post) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="mb-3"><label class="form-label">Title</label><input name="title" class="form-control" required value="{{ old('title', $post->title) }}"></div>
            <div class="mb-3"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ old('slug', $post->slug) }}"></div>
            <div class="mb-3">
                <label class="form-label">Category</label>
                <select name="blog_category_id" class="form-select">
                    <option value="">—</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('blog_category_id', $post->blog_category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Excerpt</label><textarea name="excerpt" class="form-control" rows="2">{{ old('excerpt', $post->excerpt) }}</textarea></div>
            <div class="mb-3"><label class="form-label">Body (sanitized HTML)</label><textarea name="body" class="form-control" rows="10">{{ old('body', $post->body) }}</textarea></div>
            <div class="mb-3"><label class="form-label">Cover image</label><input type="file" name="cover_image_file" class="form-control" accept="image/*"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="pub" @checked(old('is_published', $post->is_published))><label class="form-check-label" for="pub">Published</label></div>
            <button class="btn btn-rkd-maroon" type="submit">Save</button>
        </form>
    </div>
@endsection
