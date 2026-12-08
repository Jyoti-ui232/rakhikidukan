<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreAddressRequest;
use App\Models\Address;
use App\Models\Country;
use App\Services\Storefront\StorefrontContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(StorefrontContext $context): View
    {
        $user = auth()->user();

        return view('storefront.account.addresses.index', [
            'addresses' => $user->addresses()->latest('id')->get(),
            'countries' => $context->countries(),
        ]);
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user('web');
        $data = $request->validated();
        $country = Country::query()->where('iso2', $data['country_iso2'])->first();

        if ($data['is_default'] ?? false) {
            Address::query()
                ->where('user_id', $user->id)
                ->where('type', $data['type'])
                ->update(['is_default' => false]);
        }

        $user->addresses()->create([
            ...$data,
            'country_id' => $country?->id,
            'is_default' => (bool) ($data['is_default'] ?? false),
        ]);

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Address saved.');
    }

    public function update(StoreAddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($address);

        $data = $request->validated();
        $country = Country::query()->where('iso2', $data['country_iso2'])->first();

        if ($data['is_default'] ?? false) {
            Address::query()
                ->where('user_id', $address->user_id)
                ->where('type', $data['type'])
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
        }

        $address->update([
            ...$data,
            'country_id' => $country?->id,
            'is_default' => (bool) ($data['is_default'] ?? false),
        ]);

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Address updated.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorizeAddress($address);
        $address->delete();

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Address removed.');
    }

    private function authorizeAddress(Address $address): void
    {
        abort_unless((int) $address->user_id === (int) auth()->id(), 404);
    }
}
