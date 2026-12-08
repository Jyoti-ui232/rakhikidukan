<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\UpdateShoppingContextRequest;
use Illuminate\Http\RedirectResponse;

class ShoppingContextController extends Controller
{
    public function update(UpdateShoppingContextRequest $request): RedirectResponse
    {
        $request->session()->put('storefront.country_iso2', strtoupper($request->string('country')->toString()));
        $request->session()->put('storefront.currency_code', strtoupper($request->string('currency')->toString()));

        return back();
    }
}
