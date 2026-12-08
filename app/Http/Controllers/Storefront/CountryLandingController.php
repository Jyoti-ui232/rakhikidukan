<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Services\Catalogue\CatalogueQuery;
use App\Services\Catalogue\ProductPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CountryLandingController extends Controller
{
    public function __construct(
        private readonly CatalogueQuery $catalogue,
        private readonly ProductPricing $pricing,
    ) {}

    public function show(Request $request, Country $country): View|RedirectResponse
    {
        abort_unless($country->is_active, 404);

        $request->session()->put('storefront.country_iso2', strtoupper($country->iso2));

        $currency = $country->defaultCurrency;
        if ($currency && $currency->is_active) {
            $request->session()->put('storefront.currency_code', strtoupper($currency->code));
        }

        $products = $this->catalogue->paginate([
            'sort' => 'popular',
        ], 12);

        return view('storefront.countries.show', [
            'country' => $country->loadMissing('defaultCurrency'),
            'products' => $products,
            'pricing' => $this->pricing,
        ]);
    }
}
