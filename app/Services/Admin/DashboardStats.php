<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardStats
{
    /**
     * @return array{
     *     customers: int,
     *     admins: int,
     *     products: int,
     *     active_products: int,
     *     orders_total: int,
     *     orders_pending: int,
     *     orders_completed: int,
     *     orders_cancelled: int,
     *     revenue_paid: string,
     *     low_stock: int,
     *     inventory_units: int,
     *     recent_orders: Collection<int, Order>,
     *     bestsellers: Collection<int, Product>,
     *     country_sales: Collection<int, object>,
     *     monthly_chart: list<array{label: string, orders: int, revenue: string}>
     * }
     */
    public function all(): array
    {
        $paidStatuses = ['paid'];
        $completedStatuses = ['delivered'];
        $cancelledStatuses = ['cancelled', 'canceled'];
        $openStatuses = ['placed', 'paid', 'processing', 'awaiting_payment', 'shipped'];

        $revenue = Order::query()
            ->whereIn('payment_status', $paidStatuses)
            ->sum('grand_total');

        if (Schema::hasTable('inventory_balances')) {
            $lowStock = InventoryBalance::query()->lowStock()->count();
            $inventoryUnits = (int) InventoryBalance::query()
                ->get(['qty_on_hand', 'qty_reserved'])
                ->sum(fn (InventoryBalance $balance): int => max(0, (int) $balance->qty_on_hand - (int) $balance->qty_reserved));
        } else {
            $lowStock = Product::query()
                ->whereNotNull('stock_qty')
                ->where('stock_qty', '<=', 5)
                ->where('is_active', true)
                ->count();

            $inventoryUnits = (int) Product::query()
                ->whereNotNull('stock_qty')
                ->sum('stock_qty');
        }

        return [
            'customers' => User::query()->count(),
            'admins' => Admin::query()->count(),
            'products' => Product::query()->count(),
            'active_products' => Product::query()->where('is_active', true)->count(),
            'orders_total' => Order::query()->count(),
            'orders_pending' => Order::query()->whereIn('status', $openStatuses)->count(),
            'orders_completed' => Order::query()->whereIn('status', $completedStatuses)->count(),
            'orders_cancelled' => Order::query()->whereIn('status', $cancelledStatuses)->count(),
            'revenue_paid' => number_format((float) $revenue, 2, '.', ''),
            'low_stock' => $lowStock,
            'inventory_units' => $inventoryUnits,
            'recent_orders' => Order::query()
                ->latest('placed_at')
                ->latest('id')
                ->limit(8)
                ->get(['id', 'order_number', 'status', 'payment_status', 'grand_total', 'currency_code', 'country_name', 'placed_at']),
            'bestsellers' => Product::query()
                ->orderByDesc('sales_count')
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'sku', 'sales_count', 'stock_qty', 'is_active']),
            'country_sales' => Order::query()
                ->select([
                    'country_iso2',
                    'country_name',
                    DB::raw('COUNT(*) as order_count'),
                    DB::raw('SUM(grand_total) as revenue'),
                ])
                ->whereIn('payment_status', $paidStatuses)
                ->groupBy('country_iso2', 'country_name')
                ->orderByDesc('revenue')
                ->limit(8)
                ->get(),
            'monthly_chart' => $this->monthlyChart(),
        ];
    }

    /**
     * @return list<array{label: string, orders: int, revenue: string}>
     */
    private function monthlyChart(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(5);
        $end = Carbon::now()->endOfMonth();

        $orders = Order::query()
            ->where(function ($query) use ($start): void {
                $query->where('placed_at', '>=', $start)
                    ->orWhere(function ($inner) use ($start): void {
                        $inner->whereNull('placed_at')->where('created_at', '>=', $start);
                    });
            })
            ->where(function ($query) use ($end): void {
                $query->where('placed_at', '<=', $end)
                    ->orWhere(function ($inner) use ($end): void {
                        $inner->whereNull('placed_at')->where('created_at', '<=', $end);
                    });
            })
            ->get(['placed_at', 'created_at', 'payment_status', 'grand_total']);

        $grouped = [];
        foreach ($orders as $order) {
            $when = $order->placed_at ?? $order->created_at;
            if (! $when) {
                continue;
            }
            $key = $when->format('Y-m');
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['orders' => 0, 'revenue' => 0.0];
            }
            $grouped[$key]['orders']++;
            if ($order->payment_status === 'paid') {
                $grouped[$key]['revenue'] += (float) $order->grand_total;
            }
        }

        $chart = [];
        for ($i = 0; $i < 6; $i++) {
            $month = (clone $start)->addMonths($i);
            $key = $month->format('Y-m');
            $row = $grouped[$key] ?? ['orders' => 0, 'revenue' => 0.0];
            $chart[] = [
                'label' => $month->format('M Y'),
                'orders' => (int) $row['orders'],
                'revenue' => number_format((float) $row['revenue'], 2, '.', ''),
            ];
        }

        return $chart;
    }
}
