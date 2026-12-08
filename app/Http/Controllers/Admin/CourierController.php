<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        $couriers = Courier::query()->ordered()->get();
        $providers = config('shipping.providers', []);

        return view('admin.shipping.couriers.index', compact('couriers', 'providers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:couriers,code'],
            'provider' => ['required', 'string', Rule::in(array_keys(config('shipping.providers', ['manual' => []])))],
            'tracking_url_template' => ['nullable', 'string', 'max:500'],
            'supports_booking' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        // Manual never supports booking; http_stub only if enabled in config.
        $supportsBooking = false;
        if ($data['provider'] === 'http_stub') {
            $supportsBooking = (bool) (config('shipping.providers.http_stub.enabled') ?? false)
                && filled(config('shipping.providers.http_stub.base_url'));
        }

        $courier = Courier::query()->create([
            'name' => $data['name'],
            'code' => strtolower($data['code']),
            'provider' => $data['provider'],
            'tracking_url_template' => $data['tracking_url_template'] ?? null,
            'supports_booking' => $supportsBooking,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => $data['sort_order'] ?? 0,
            'config' => null,
        ]);

        $this->logger->log('courier_created', 'shipping', $courier);

        return back()->with('status', 'Courier saved. Labels require a confirmed live provider booking.');
    }

    public function update(Request $request, Courier $courier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('couriers', 'code')->ignore($courier->id)],
            'provider' => ['required', 'string', Rule::in(array_keys(config('shipping.providers', ['manual' => []])))],
            'tracking_url_template' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $supportsBooking = false;
        if ($data['provider'] === 'http_stub') {
            $supportsBooking = (bool) (config('shipping.providers.http_stub.enabled') ?? false)
                && filled(config('shipping.providers.http_stub.base_url'));
        }

        $courier->update([
            'name' => $data['name'],
            'code' => strtolower($data['code']),
            'provider' => $data['provider'],
            'tracking_url_template' => $data['tracking_url_template'] ?? null,
            'supports_booking' => $supportsBooking,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->logger->log('courier_updated', 'shipping', $courier);

        return back()->with('status', 'Courier updated.');
    }
}
