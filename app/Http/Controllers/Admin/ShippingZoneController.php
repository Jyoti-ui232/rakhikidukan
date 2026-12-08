<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\ShippingZone;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShippingZoneController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:shipping_zones,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'country_ids' => ['nullable', 'array'],
            'country_ids.*' => ['integer', 'exists:countries,id'],
        ]);

        $zone = ShippingZone::query()->create([
            'name' => $data['name'],
            'code' => strtolower($data['code']),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $zone->countries()->sync($data['country_ids'] ?? []);

        $this->logger->log('zone_created', 'shipping', $zone);

        return back()->with('status', 'Shipping zone created.');
    }

    public function edit(ShippingZone $zone): View
    {
        $zone->load('countries');
        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);

        return view('admin.shipping.zones.edit', compact('zone', 'countries'));
    }

    public function update(Request $request, ShippingZone $zone): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('shipping_zones', 'code')->ignore($zone->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'country_ids' => ['nullable', 'array'],
            'country_ids.*' => ['integer', 'exists:countries,id'],
        ]);

        $zone->update([
            'name' => $data['name'],
            'code' => strtolower($data['code']),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
        $zone->countries()->sync($data['country_ids'] ?? []);

        $this->logger->log('zone_updated', 'shipping', $zone);

        return redirect()->route('admin.shipping.methods.index')->with('status', 'Zone updated.');
    }
}
