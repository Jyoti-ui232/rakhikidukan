<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelOrderRequest;
use App\Http\Requests\Admin\StoreOrderNoteRequest;
use App\Http\Requests\Admin\StoreOrderRefundRequest;
use App\Http\Requests\Admin\UpdateOrderPaymentStatusRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Requests\Admin\UpdateOrderTrackingRequest;
use App\Models\ActivityLog;
use App\Models\Country;
use App\Models\Order;
use App\Services\Admin\ActivityLogger;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['user:id,name,email', 'country:id,name,iso2'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->integer('country_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('placed_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('placed_at', '<=', $request->date('to')))
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('order_number', 'like', $term)
                        ->orWhere('guest_email', 'like', $term)
                        ->orWhere('tracking_number', 'like', $term)
                        ->orWhere('coupon_code', 'like', $term)
                        ->orWhereHas('user', function ($user) use ($term): void {
                            $user->where('email', 'like', $term)
                                ->orWhere('name', 'like', $term)
                                ->orWhere('phone', 'like', $term);
                        });
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);

        return view('admin.orders.index', compact('orders', 'countries'));
    }

    public function show(Order $order): View
    {
        $order->load([
            'items.product:id,name,slug',
            'items.variant:id,name,sku',
            'user:id,name,email,phone',
            'payments.transactions',
            'statusHistories.admin:id,name',
            'adminNotes.admin:id,name',
            'refunds.admin:id,name',
            'country:id,name,iso2',
        ]);

        $activity = ActivityLog::query()
            ->where('module', 'orders')
            ->where('subject_type', $order->getMorphClass())
            ->where('subject_id', $order->id)
            ->with('admin:id,name')
            ->latest('id')
            ->limit(50)
            ->get();

        $nextStatuses = $this->orders->allowedNextStatuses($order);

        return view('admin.orders.show', compact('order', 'activity', 'nextStatuses'));
    }

    public function invoice(Order $order): View
    {
        $order->load(['items', 'user:id,name,email,phone']);

        return view('admin.orders.invoice', compact('order'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $order = $this->orders->transitionStatus($order, $data['status'], $admin, $data);

        $this->logger->log('status_updated', 'orders', $order, [
            'status' => $order->status,
            'tracking_number' => $order->tracking_number,
        ], $admin);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Order status updated to '.$order->status.'.');
    }

    public function updatePaymentStatus(UpdateOrderPaymentStatusRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $order = $this->orders->updatePaymentStatus(
            $order,
            $data['payment_status'],
            $admin,
            $data['note'] ?? null,
        );

        $this->logger->log('payment_status_updated', 'orders', $order, [
            'payment_status' => $order->payment_status,
        ], $admin);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Payment status set to '.$order->payment_status.'.');
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $order = $this->orders->cancel($order, $admin, $data);

        $this->logger->log('cancelled', 'orders', $order, [
            'reason' => $data['reason'],
        ], $admin);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Order cancelled and inventory released where applicable.');
    }

    public function storeRefund(StoreOrderRefundRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $refund = $this->orders->recordRefund($order, $data, $admin);

        $this->logger->log('refund_recorded', 'orders', $order, [
            'refund_id' => $refund->id,
            'amount' => $refund->amount,
        ], $admin);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Refund of '.$refund->amount.' '.$refund->currency_code.' recorded.');
    }

    public function storeNote(StoreOrderNoteRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $note = $this->orders->addNote(
            $order,
            $data['body'],
            $admin,
            (bool) ($data['is_customer_visible'] ?? false),
        );

        $this->logger->log('note_added', 'orders', $order, [
            'note_id' => $note->id,
            'customer_visible' => $note->is_customer_visible,
        ], $admin);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Note added.');
    }

    public function updateTracking(UpdateOrderTrackingRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $order = $this->orders->updateTracking($order, $data, $admin);

        $this->logger->log('tracking_updated', 'orders', $order, [
            'tracking_number' => $order->tracking_number,
            'tracking_courier' => $order->tracking_courier,
        ], $admin);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Customer tracking details saved.');
    }
}
