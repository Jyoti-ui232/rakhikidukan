<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Catalogue\HomepageCatalogue;
use App\Services\Catalogue\ProductPricing;
use App\Services\Storefront\RecentlyViewedStore;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly HomepageCatalogue $homepage,
        private readonly ProductPricing $pricing,
        private readonly RecentlyViewedStore $recentlyViewed,
    ) {}

    public function __invoke(): View
    {
        return view('storefront.home', [
            'sections' => $this->homepage->sections(),
            'pricing' => $this->pricing,
            'copy' => config('storefront.homepage.copy', []),
            'recentlyViewed' => $this->recentlyViewed->products(),
        ]);
    }
}
