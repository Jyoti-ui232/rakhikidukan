<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShippingMethodController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        $methods = ShippingMethod::query()->ordered()->withCount('rates')->get();
        $zones = ShippingZone::query()->ordered()->with('countries:id,name,iso2')->get();

        return view('admin.shipping.methods.index', compact('methods', 'zones'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:shipping_methods,code'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $method = ShippingMethod::query()->create([
            'name' => $data['name'],
            'code' => strtolower($data['code']),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->logger->log('created', 'shipping', $method, ['code' => $method->code]);

        return back()->with('status', 'Shipping method created.');
    }

    public function update(Request $request, ShippingMethod $method): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('shipping_methods', 'code')->ignore($method->id)],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $method->update([
            'name' => $data['name'],
            'code' => strtolower($data['code']),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->logger->log('updated', 'shipping', $method);

        return back()->with('status', 'Shipping method updated.');
    }

    public function show(ShippingMethod $method): View
    {
        $method->load(['rates.country', 'rates.zone']);
        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);
        $zones = ShippingZone::query()->ordered()->get(['id', 'name', 'code']);

        return view('admin.shipping.methods.show', compact('method', 'countries', 'zones'));
    }

    public function storeRate(Request $request, ShippingMethod $method): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['nullable', 'exists:countries,id'],
            'shipping_zone_id' => ['nullable', 'exists:shipping_zones,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'free_over_amount' => ['nullable', 'numeric', 'min:0'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_order' => ['nullable', 'numeric', 'min:0'],
            'estimate_min_days' => ['nullable', 'integer', 'min:0'],
            'estimate_max_days' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (empty($data['country_id']) && empty($data['shipping_zone_id'])) {
            return back()->withErrors(['country_id' => 'Choose a country or a shipping zone.']);
        }

        // Country is required by schema historically — use first zone country when zone-only.
        $countryId = $data['country_id'] ?? null;
        if ($countryId === null && ! empty($data['shipping_zone_id'])) {
            $zone = ShippingZone::query()->with('countries')->find($data['shipping_zone_id']);
            $countryId = $zone?->countries->first()?->id;
            if ($countryId === null) {
                return back()->withErrors(['shipping_zone_id' => 'Zone has no countries; add countries first.']);
            }
        }

        $rate = ShippingRate::query()->create([
            'shipping_method_id' => $method->id,
            'country_id' => $countryId,
            'shipping_zone_id' => $data['shipping_zone_id'] ?? null,
            'price' => number_format((float) $data['price'], 2, '.', ''),
            'free_over_amount' => isset($data['free_over_amount'])
                ? number_format((float) $data['free_over_amount'], 2, '.', '')
                : null,
            'min_order' => $data['min_order'] ?? null,
            'max_order' => $data['max_order'] ?? null,
            'estimate_min_days' => $data['estimate_min_days'] ?? null,
            'estimate_max_days' => $data['estimate_max_days'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->logger->log('rate_created', 'shipping', $method, ['rate_id' => $rate->id]);

        return back()->with('status', 'Rate saved (free-over applies when set).');
    }

    public function destroyRate(ShippingMethod $method, ShippingRate $rate): RedirectResponse
    {
        abort_unless($rate->shipping_method_id === $method->id, 404);
        $rate->delete();
        $this->logger->log('rate_deleted', 'shipping', $method, ['rate_id' => $rate->id]);

        return back()->with('status', 'Rate deleted.');
    }
}
