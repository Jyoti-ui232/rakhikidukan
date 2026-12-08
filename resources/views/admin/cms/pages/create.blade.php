@extends('layouts.admin')
@section('title', 'New page')
@section('content')
    <h1 class="h3 fw-bold mb-4">New CMS page</h1>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.cms.pages.store') }}">
            @csrf
            <div class="mb-3"><label class="form-label">Title</label><input name="title" class="form-control" required value="{{ old('title') }}"></div>
            <div class="mb-3"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ old('slug') }}"></div>
            <div class="mb-3"><label class="form-label">Body (HTML, sanitized)</label><textarea name="body" rows="10" class="form-control">{{ old('body') }}</textarea></div>
            <div class="mb-3"><label class="form-label">Meta title</label><input name="meta_title" class="form-control" value="{{ old('meta_title') }}"></div>
            <div class="mb-3"><label class="form-label">Meta description</label><input name="meta_description" class="form-control" value="{{ old('meta_description') }}"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="pub" @checked(old('is_published'))><label class="form-check-label" for="pub">Published</label></div>
            <button class="btn btn-rkd-maroon" type="submit">Create</button>
        </form>
    </div>
@endsection
