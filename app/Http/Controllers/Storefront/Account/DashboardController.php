<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user('web');

        $recentOrders = Order::query()
            ->where('user_id', $user->id)
            ->latest('placed_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('storefront.account.dashboard', [
            'user' => $user,
            'recentOrders' => $recentOrders,
            'addressCount' => $user->addresses()->count(),
            'orderCount' => Order::query()->where('user_id', $user->id)->count(),
        ]);
    }
}
