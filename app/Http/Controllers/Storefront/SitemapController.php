<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => route('catalogue.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('blog.index'), 'changefreq' => 'weekly', 'priority' => '0.7'],
        ];

        foreach (Category::query()->active()->get(['slug', 'updated_at']) as $category) {
            $urls[] = [
                'loc' => route('categories.show', $category),
                'lastmod' => optional($category->updated_at)?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }

        foreach (Product::query()->published()->get(['slug', 'updated_at']) as $product) {
            $urls[] = [
                'loc' => route('products.show', $product),
                'lastmod' => optional($product->updated_at)?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        foreach (CmsPage::query()->published()->get(['slug', 'updated_at']) as $page) {
            $urls[] = [
                'loc' => route('pages.show', $page),
                'lastmod' => optional($page->updated_at)?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ];
        }

        foreach (BlogPost::query()->published()->get(['slug', 'updated_at', 'published_at']) as $post) {
            $urls[] = [
                'loc' => route('blog.show', $post),
                'lastmod' => optional($post->updated_at ?? $post->published_at)?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        $xml = view('storefront.seo.sitemap', compact('urls'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
