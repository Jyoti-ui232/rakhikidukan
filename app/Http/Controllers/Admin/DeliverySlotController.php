<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliverySlot;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeliverySlotController extends Controller
{
    public function index(): View
    {
        $slots = DeliverySlot::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.shipping.delivery-slots.index', compact('slots'));
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $slot = DeliverySlot::query()->create($this->validated($request));
        $logger->log('created', 'shipping', $slot, ['name' => $slot->name]);

        return back()->with('status', 'Delivery slot saved.');
    }

    public function update(Request $request, DeliverySlot $deliverySlot, ActivityLogger $logger): RedirectResponse
    {
        $deliverySlot->update($this->validated($request));
        $logger->log('updated', 'shipping', $deliverySlot, ['name' => $deliverySlot->name]);

        return back()->with('status', 'Delivery slot updated.');
    }

    public function destroy(DeliverySlot $deliverySlot, ActivityLogger $logger): RedirectResponse
    {
        $logger->log('deleted', 'shipping', null, ['name' => $deliverySlot->name]);
        $deliverySlot->delete();

        return back()->with('status', 'Delivery slot deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'time_range' => ['nullable', 'string', 'max:80'],
            'type' => ['required', Rule::in(['standard', 'same_day', 'fixed'])],
            'extra_charge' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        return [
            'name' => $data['name'],
            'time_range' => $data['time_range'] ?? null,
            'type' => $data['type'],
            'extra_charge' => number_format((float) ($data['extra_charge'] ?? 0), 2, '.', ''),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }
};
