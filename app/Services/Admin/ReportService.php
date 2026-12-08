<?php

namespace App\Services\Admin;

use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Purchase;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * @return array{from: Carbon, to: Carbon}
     */
    public function resolveDateRange(?string $from, ?string $to): array
    {
        $end = filled($to) ? Carbon::parse($to)->endOfDay() : now()->endOfDay();
        $start = filled($from) ? Carbon::parse($from)->startOfDay() : $end->copy()->subDays(29)->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return ['from' => $start, 'to' => $end];
    }

    /**
     * @return array<string, mixed>
     */
    public function salesSummary(Carbon $from, Carbon $to): array
    {
        $orders = Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->whereNotIn('status', ['cancelled']);

        return [
            'orders_count' => (clone $orders)->count(),
            'gross_revenue' => (clone $orders)->sum('grand_total'),
            'discount_total' => (clone $orders)->sum('discount'),
            'shipping_total' => (clone $orders)->sum('shipping'),
            'paid_revenue' => (clone $orders)->where('payment_status', 'paid')->sum('grand_total'),
            'refunded_total' => (clone $orders)->sum('refunded_total'),
        ];
    }

    /**
     * @return Collection<int, object>
     */
    public function ordersByDay(Carbon $from, Carbon $to): Collection
    {
        return Order::query()
            ->selectRaw('DATE(placed_at) as day, COUNT(*) as orders_count, SUM(grand_total) as revenue')
            ->whereBetween('placed_at', [$from, $to])
            ->whereNotIn('status', ['cancelled'])
            ->groupBy('day')
            ->orderBy('day')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function revenueByCountry(Carbon $from, Carbon $to): Collection
    {
        return Order::query()
            ->selectRaw('country_iso2, country_name, COUNT(*) as orders_count, SUM(grand_total) as revenue')
            ->whereBetween('placed_at', [$from, $to])
            ->whereNotIn('status', ['cancelled'])
            ->groupBy('country_iso2', 'country_name')
            ->orderByDesc('revenue')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function topProducts(Carbon $from, Carbon $to, int $limit = 50): Collection
    {
        return OrderItem::query()
            ->selectRaw('order_items.product_id, order_items.name, order_items.sku, SUM(order_items.qty) as qty_sold, SUM(order_items.total) as revenue')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->whereNotIn('orders.status', ['cancelled'])
            ->whereNull('orders.deleted_at')
            ->groupBy('order_items.product_id', 'order_items.name', 'order_items.sku')
            ->orderByDesc('qty_sold')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, InventoryBalance>
     */
    public function inventorySnapshot(): Collection
    {
        return InventoryBalance::query()
            ->with(['variant.product', 'warehouse'])
            ->orderBy('warehouse_id')
            ->orderBy('variant_id')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function supplierSpend(Carbon $from, Carbon $to): Collection
    {
        return Purchase::query()
            ->selectRaw('purchases.supplier_id, suppliers.name as supplier_name, COUNT(*) as purchases_count, SUM(purchases.grand_total) as spend')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->whereBetween('purchases.ordered_at', [$from, $to])
            ->whereNull('purchases.deleted_at')
            ->groupBy('purchases.supplier_id', 'suppliers.name')
            ->orderByDesc('spend')
            ->get();
    }

    /**
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    public function csvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
