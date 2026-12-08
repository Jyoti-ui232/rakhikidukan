<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Services\Admin\ActivityLogger;
use App\Services\Admin\MediaUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CountryController extends Controller
{
    public function index(Request $request): View
    {
        $countries = Country::query()
            ->with('defaultCurrency')
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('iso2', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('admin.countries.index', compact('countries'));
    }

    public function create(): View
    {
        return view('admin.countries.create', [
            'currencies' => Currency::query()->ordered()->get(),
        ]);
    }

    public function store(Request $request, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('flag')) {
            $data['flag_path'] = $uploader->store($request->file('flag'), 'flags');
        }

        if ($data['is_default']) {
            Country::query()->update(['is_default' => false]);
        }

        $country = Country::query()->create($data);
        $logger->log('created', 'countries', $country, ['iso2' => $country->iso2]);

        return redirect()->route('admin.countries.index')->with('status', 'Country created.');
    }

    public function edit(Country $country): View
    {
        return view('admin.countries.edit', [
            'country' => $country,
            'currencies' => Currency::query()->ordered()->get(),
        ]);
    }

    public function update(Request $request, Country $country, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request, $country);

        if ($request->hasFile('flag')) {
            $uploader->delete($country->flag_path);
            $data['flag_path'] = $uploader->store($request->file('flag'), 'flags');
        }
        if ($request->boolean('remove_flag')) {
            $uploader->delete($country->flag_path);
            $data['flag_path'] = null;
        }

        if ($data['is_default']) {
            Country::query()->whereKeyNot($country->id)->update(['is_default' => false]);
        }

        $country->fill($data)->save();
        $logger->log('updated', 'countries', $country, ['iso2' => $country->iso2]);

        return redirect()->route('admin.countries.index')->with('status', 'Country updated.');
    }

    public function destroy(Country $country, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        if ($country->productCountryPrices()->exists() || $country->is_default) {
            return back()->withErrors(['country' => 'Deactivate countries that have prices or are the default; do not hard delete.']);
        }

        $uploader->delete($country->flag_path);
        $snapshot = ['name' => $country->name, 'iso2' => $country->iso2];
        $country->delete();
        $logger->log('deleted', 'countries', null, $snapshot);

        return redirect()->route('admin.countries.index')->with('status', 'Country deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Country $country = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', Rule::unique('countries', 'slug')->ignore($country?->id)],
            'iso2' => ['required', 'string', 'size:2', Rule::unique('countries', 'iso2')->ignore($country?->id)],
            'iso3' => ['nullable', 'string', 'size:3'],
            'phone_code' => ['nullable', 'string', 'max:16'],
            'default_currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'shipping_enabled' => ['sometimes', 'boolean'],
            'tax_enabled' => ['sometimes', 'boolean'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'delivery_estimate_min_days' => ['nullable', 'integer', 'min:0'],
            'delivery_estimate_max_days' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'flag' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_flag' => ['sometimes', 'boolean'],
        ]);

        return [
            'name' => $data['name'],
            'slug' => Str::slug($data['slug'] ?: $data['name']),
            'iso2' => strtoupper($data['iso2']),
            'iso3' => isset($data['iso3']) ? strtoupper($data['iso3']) : null,
            'phone_code' => $data['phone_code'] ?? null,
            'default_currency_id' => $data['default_currency_id'],
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
            'shipping_enabled' => $request->boolean('shipping_enabled', true),
            'tax_enabled' => $request->boolean('tax_enabled'),
            'contact_email' => $data['contact_email'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'delivery_estimate_min_days' => $data['delivery_estimate_min_days'] ?? null,
            'delivery_estimate_max_days' => $data['delivery_estimate_max_days'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
