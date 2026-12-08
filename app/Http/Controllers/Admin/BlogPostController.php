<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\Admin\ActivityLogger;
use App\Services\Admin\MediaUploader;
use App\Services\Cms\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly MediaUploader $uploads,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        $posts = BlogPost::query()->with('category:id,name')->latest('id')->paginate(20);
        $categories = BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.cms.blog.index', compact('posts', 'categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:blog_categories,slug'],
        ]);

        BlogCategory::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['slug'] ?? $data['name']),
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return back()->with('status', 'Blog category created.');
    }

    public function updateCategory(Request $request, BlogCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('blog_categories', 'slug')->ignore($category->id)],
        ]);

        $category->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['slug'] ?? $data['name']),
        ]);

        return back()->with('status', 'Blog category updated.');
    }

    public function destroyCategory(BlogCategory $category): RedirectResponse
    {
        if ($category->posts()->exists()) {
            return back()->withErrors(['category' => 'Move or delete posts in this category first.']);
        }

        $category->delete();

        return back()->with('status', 'Blog category deleted.');
    }

    public function create(): View
    {
        $categories = BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.cms.blog.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('cover_image_file')) {
            $data['cover_image'] = $this->uploads->store($request->file('cover_image_file'), 'blog');
        }
        unset($data['cover_image_file']);
        $data['author_admin_id'] = $request->user('admin')?->id;

        $post = BlogPost::query()->create($data);
        $this->logger->log('created', 'blogs', $post);

        return redirect()->route('admin.cms.blog.index')->with('status', 'Blog post created.');
    }

    public function edit(BlogPost $post): View
    {
        $categories = BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.cms.blog.edit', compact('post', 'categories'));
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $data = $this->validated($request, $post);
        if ($request->hasFile('cover_image_file')) {
            $this->uploads->delete($post->cover_image);
            $data['cover_image'] = $this->uploads->store($request->file('cover_image_file'), 'blog');
        }
        unset($data['cover_image_file']);

        $post->update($data);
        $this->logger->log('updated', 'blogs', $post);

        return redirect()->route('admin.cms.blog.index')->with('status', 'Blog post updated.');
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $this->uploads->delete($post->cover_image);
        $post->delete();
        $this->logger->log('deleted', 'blogs', null, ['post_id' => $post->id]);

        return redirect()->route('admin.cms.blog.index')->with('status', 'Blog post deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BlogPost $post = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('blog_posts', 'slug')->ignore($post?->id)],
            'blog_category_id' => ['nullable', 'exists:blog_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
        ]);

        $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        $data['body'] = $this->sanitizer->sanitize($data['body'] ?? '');
        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
