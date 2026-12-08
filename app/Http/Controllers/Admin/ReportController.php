<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        $range = $this->reports->resolveDateRange(
            $request->input('from'),
            $request->input('to'),
        );

        return view('admin.reports.index', [
            'from' => $range['from'],
            'to' => $range['to'],
            'summary' => $this->reports->salesSummary($range['from'], $range['to']),
            'ordersByDay' => $this->reports->ordersByDay($range['from'], $range['to']),
            'byCountry' => $this->reports->revenueByCountry($range['from'], $range['to']),
            'topProducts' => $this->reports->topProducts($range['from'], $range['to']),
            'inventory' => $this->reports->inventorySnapshot()->take(40),
            'suppliers' => $this->reports->supplierSpend($range['from'], $range['to']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->string('type')->toString() ?: 'orders';
        $range = $this->reports->resolveDateRange(
            $request->input('from'),
            $request->input('to'),
        );
        $from = $range['from'];
        $to = $range['to'];
        $stamp = $from->format('Ymd').'-'.$to->format('Ymd');

        return match ($type) {
            'revenue' => $this->reports->csvDownload(
                "revenue-{$stamp}.csv",
                ['day', 'orders_count', 'revenue'],
                $this->reports->ordersByDay($from, $to)->map(fn ($r) => [$r->day, $r->orders_count, $r->revenue])
            ),
            'products' => $this->reports->csvDownload(
                "products-{$stamp}.csv",
                ['product_id', 'name', 'sku', 'qty_sold', 'revenue'],
                $this->reports->topProducts($from, $to, 500)->map(fn ($r) => [
                    $r->product_id, $r->name, $r->sku, $r->qty_sold, $r->revenue,
                ])
            ),
            'inventory' => $this->reports->csvDownload(
                "inventory-{$stamp}.csv",
                ['warehouse', 'sku', 'product', 'qty_on_hand', 'qty_reserved'],
                $this->reports->inventorySnapshot()->map(fn ($b) => [
                    $b->warehouse?->code,
                    $b->variant?->sku,
                    $b->variant?->product?->name,
                    $b->qty_on_hand,
                    $b->qty_reserved,
                ])
            ),
            'suppliers' => $this->reports->csvDownload(
                "suppliers-{$stamp}.csv",
                ['supplier_id', 'supplier', 'purchases_count', 'spend'],
                $this->reports->supplierSpend($from, $to)->map(fn ($r) => [
                    $r->supplier_id, $r->supplier_name, $r->purchases_count, $r->spend,
                ])
            ),
            'country' => $this->reports->csvDownload(
                "country-{$stamp}.csv",
                ['country_iso2', 'country_name', 'orders_count', 'revenue'],
                $this->reports->revenueByCountry($from, $to)->map(fn ($r) => [
                    $r->country_iso2, $r->country_name, $r->orders_count, $r->revenue,
                ])
            ),
            default => $this->reports->csvDownload(
                "orders-{$stamp}.csv",
                ['order_number', 'placed_at', 'status', 'payment_status', 'country_iso2', 'grand_total', 'currency_code'],
                \App\Models\Order::query()
                    ->whereBetween('placed_at', [$from, $to])
                    ->orderBy('placed_at')
                    ->get(['order_number', 'placed_at', 'status', 'payment_status', 'country_iso2', 'grand_total', 'currency_code'])
                    ->map(fn ($o) => [
                        $o->order_number,
                        optional($o->placed_at)->toDateTimeString(),
                        $o->status,
                        $o->payment_status,
                        $o->country_iso2,
                        $o->grand_total,
                        $o->currency_code,
                    ])
            ),
        };
    }
}
