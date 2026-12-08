<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->where('user_id', $request->user('web')->id)
            ->withCount('items')
            ->latest('placed_at')
            ->latest('id')
            ->paginate(10);

        return view('storefront.account.orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless((int) $order->user_id === (int) $request->user('web')->id, 404);

        $order->load([
            'items',
            'payments',
            'adminNotes' => fn ($q) => $q->where('is_customer_visible', true)->latest('id'),
        ]);

        return view('storefront.account.orders.show', [
            'order' => $order,
            'trackingSteps' => $order->trackingSteps(),
        ]);
    }
}
