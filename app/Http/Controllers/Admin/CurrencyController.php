<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CurrencyController extends Controller
{
    public function index(): View
    {
        $currencies = Currency::query()->ordered()->paginate(20);

        return view('admin.currencies.index', compact('currencies'));
    }

    public function create(): View
    {
        return view('admin.currencies.create');
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request);

        if ($data['is_default']) {
            Currency::query()->update(['is_default' => false]);
        }

        $currency = Currency::query()->create($data);
        $logger->log('created', 'currencies', $currency, ['code' => $currency->code]);

        return redirect()->route('admin.currencies.index')->with('status', 'Currency created.');
    }

    public function edit(Currency $currency): View
    {
        $rates = ExchangeRate::query()
            ->with(['fromCurrency', 'toCurrency'])
            ->where(function ($query) use ($currency): void {
                $query->where('from_currency_id', $currency->id)
                    ->orWhere('to_currency_id', $currency->id);
            })
            ->get();

        return view('admin.currencies.edit', [
            'currency' => $currency,
            'rates' => $rates,
            'currencies' => Currency::query()->whereKeyNot($currency->id)->ordered()->get(),
        ]);
    }

    public function update(Request $request, Currency $currency, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request, $currency);

        if ($data['is_default']) {
            Currency::query()->whereKeyNot($currency->id)->update(['is_default' => false]);
        }

        $currency->fill($data)->save();
        $logger->log('updated', 'currencies', $currency, ['code' => $currency->code]);

        return redirect()->route('admin.currencies.index')->with('status', 'Currency updated.');
    }

    public function destroy(Currency $currency, ActivityLogger $logger): RedirectResponse
    {
        if ($currency->countries()->exists() || $currency->productCountryPrices()->exists() || $currency->is_default) {
            return back()->withErrors(['currency' => 'Deactivate currencies in use; do not hard delete the default or priced currencies.']);
        }

        $snapshot = ['code' => $currency->code, 'name' => $currency->name];
        $currency->delete();
        $logger->log('deleted', 'currencies', null, $snapshot);

        return redirect()->route('admin.currencies.index')->with('status', 'Currency deleted.');
    }

    public function storeRate(Request $request, Currency $currency, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'to_currency_id' => ['required', 'integer', 'exists:currencies,id', Rule::notIn([$currency->id])],
            'rate' => ['required', 'numeric', 'gt:0'],
        ]);

        ExchangeRate::query()->updateOrCreate(
            [
                'from_currency_id' => $currency->id,
                'to_currency_id' => $data['to_currency_id'],
            ],
            [
                'rate' => $data['rate'],
                'source' => 'manual',
                'fetched_at' => now(),
            ]
        );

        $logger->log('updated', 'currencies', $currency, [
            'exchange_rate_to' => $data['to_currency_id'],
            'rate' => $data['rate'],
            'note' => 'Manual FX rate only; does not overwrite product country prices.',
        ]);

        return back()->with('status', 'Exchange rate saved (suggestion helper only).');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Currency $currency = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'size:3', Rule::unique('currencies', 'code')->ignore($currency?->id)],
            'symbol' => ['required', 'string', 'max:8'],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:6'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return [
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'symbol' => $data['symbol'],
            'decimal_places' => (int) $data['decimal_places'],
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
