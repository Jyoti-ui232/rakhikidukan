<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Admin\ActivityLogger;
use App\Services\Shipping\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Order $order): View
    {
        $order->load(['shipments.courier', 'shipments.events']);
        $couriers = Courier::query()->active()->ordered()->get();

        return view('admin.shipping.shipments.index', compact('order', 'couriers'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'courier_id' => ['nullable', 'exists:couriers,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $shipment = $this->shipments->createDraft($order, $data, $request->user('admin'));
        $this->logger->log('shipment_draft', 'shipping', $order, ['shipment_id' => $shipment->id]);

        return redirect()
            ->route('admin.orders.shipments.index', $order)
            ->with('status', 'Draft shipment created. Book only with a live provider, or attach a real tracking number.');
    }

    public function attachTracking(Request $request, Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:120'],
            'courier_id' => ['nullable', 'exists:couriers,id'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->shipments->attachManualTracking($shipment, $data, $request->user('admin'));
        $this->logger->log('shipment_manual_tracking', 'shipping', $order, [
            'shipment_id' => $shipment->id,
            'tracking_number' => $data['tracking_number'],
        ]);

        return back()->with('status', 'Manual tracking attached (no label invented).');
    }

    public function book(Request $request, Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        try {
            $this->shipments->bookWithProvider($shipment, [], $request->user('admin'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $this->logger->log('shipment_booked', 'shipping', $order, [
            'shipment_id' => $shipment->id,
            'booking_confirmed' => true,
        ]);

        return back()->with('status', 'Provider confirmed booking. Label stored only because confirmation succeeded.');
    }

    public function storeEvent(Request $request, Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        $data = $request->validate([
            'status' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:120'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $this->shipments->addTrackingEvent($shipment, $data, false);
        $this->logger->log('shipment_event', 'shipping', $order, [
            'shipment_id' => $shipment->id,
            'status' => $data['status'],
        ]);

        return back()->with('status', 'Tracking event added.');
    }
}
