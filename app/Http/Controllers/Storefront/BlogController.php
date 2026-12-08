<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $posts = BlogPost::query()
            ->published()
            ->with('category:id,name,slug')
            ->when($request->filled('category'), function ($q) use ($request): void {
                $q->whereHas('category', fn ($c) => $c->where('slug', $request->string('category')));
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $categories = BlogCategory::query()->active()->orderBy('sort_order')->orderBy('name')->get();

        return view('storefront.blog.index', compact('posts', 'categories'));
    }

    public function show(BlogPost $post): View
    {
        abort_unless($post->is_published, 404);
        if ($post->published_at && $post->published_at->isFuture()) {
            abort(404);
        }

        $post->load('category');

        return view('storefront.blog.show', compact('post'));
    }
}
