<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use Illuminate\View\View;

class CmsPageController extends Controller
{
    public function show(CmsPage $page): View
    {
        abort_unless($page->is_published, 404);
        if ($page->published_at && $page->published_at->isFuture()) {
            abort(404);
        }

        return view('storefront.cms.page', compact('page'));
    }
}
