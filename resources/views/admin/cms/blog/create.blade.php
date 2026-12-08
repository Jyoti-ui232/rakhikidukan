@extends('layouts.admin')
@section('title', 'New blog post')
@section('content')
    <h1 class="h3 fw-bold mb-4">New blog post</h1>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.cms.blog.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3"><label class="form-label">Title</label><input name="title" class="form-control" required value="{{ old('title') }}"></div>
            <div class="mb-3"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ old('slug') }}"></div>
            <div class="mb-3">
                <label class="form-label">Category</label>
                <select name="blog_category_id" class="form-select">
                    <option value="">—</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Excerpt</label><textarea name="excerpt" class="form-control" rows="2">{{ old('excerpt') }}</textarea></div>
            <div class="mb-3"><label class="form-label">Body (sanitized HTML)</label><textarea name="body" class="form-control" rows="10">{{ old('body') }}</textarea></div>
            <div class="mb-3"><label class="form-label">Cover image</label><input type="file" name="cover_image_file" class="form-control" accept="image/*"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="pub"><label class="form-check-label" for="pub">Published</label></div>
            <button class="btn btn-rkd-maroon" type="submit">Create</button>
        </form>
    </div>
@endsection
