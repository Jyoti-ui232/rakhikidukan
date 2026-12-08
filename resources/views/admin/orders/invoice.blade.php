<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }} — {{ config('app.name') }}</title>
    <style>
        body { font-family: Georgia, "Times New Roman", serif; color: #1a1a1a; margin: 2rem; }
        h1 { font-size: 1.5rem; margin: 0 0 0.25rem; }
        .meta, table { font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        th, td { border-bottom: 1px solid #ddd; padding: 0.5rem; text-align: left; }
        th { border-bottom: 2px solid #333; }
        .totals { margin-top: 1rem; width: 16rem; margin-left: auto; }
        .totals td { border: 0; padding: 0.25rem 0; }
        .totals tr:last-child td { font-weight: bold; border-top: 1px solid #333; padding-top: 0.5rem; }
        .addresses { display: flex; gap: 2rem; margin-top: 1.5rem; }
        .addresses div { flex: 1; }
        @media print {
            .no-print { display: none; }
            body { margin: 0.75rem; }
        }
    </style>
</head>
<body>
    <p class="no-print"><button type="button" onclick="window.print()">Print</button></p>

    <header>
        <h1>{{ config('app.name') }}</h1>
        <p class="meta">Invoice / tax receipt</p>
        <p class="meta"><strong>Order:</strong> {{ $order->order_number }}</p>
        <p class="meta"><strong>Placed:</strong> {{ optional($order->placed_at)->timezone(config('app.timezone'))->format('d M Y H:i T') }}</p>
        <p class="meta"><strong>Payment:</strong> {{ $order->payment_method }} / {{ $order->payment_status }}</p>
    </header>

    <div class="addresses">
        <div>
            <h2>Ship to</h2>
            @php($ship = $order->shipping_snapshot)
            <p>{{ $ship['first_name'] ?? '' }} {{ $ship['last_name'] ?? '' }}</p>
            <p>{{ $ship['line1'] ?? '' }}</p>
            @if (! empty($ship['line2'])) <p>{{ $ship['line2'] }}</p> @endif
            <p>{{ $ship['city'] ?? '' }} {{ $ship['state'] ?? '' }} {{ $ship['postal_code'] ?? '' }}</p>
            <p>{{ $ship['country_iso2'] ?? '' }}</p>
        </div>
        <div>
            <h2>Bill to</h2>
            @php($bill = $order->billing_snapshot)
            <p>{{ $bill['first_name'] ?? '' }} {{ $bill['last_name'] ?? '' }}</p>
            <p>{{ $bill['line1'] ?? '' }}</p>
            @if (! empty($bill['line2'])) <p>{{ $bill['line2'] }}</p> @endif
            <p>{{ $bill['city'] ?? '' }} {{ $bill['state'] ?? '' }} {{ $bill['postal_code'] ?? '' }}</p>
            <p>{{ $bill['country_iso2'] ?? '' }}</p>
            <p>{{ $order->customerEmail() }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>SKU</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->sku ?: '—' }}</td>
                    <td>{{ $item->qty }}</td>
                    <td>{{ $order->currency_symbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td>{{ $order->currency_symbol }}{{ number_format((float) $item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->discount, 2) }}</td></tr>
        <tr><td>Shipping</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->shipping, 2) }}</td></tr>
        <tr><td>Tax</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->tax, 2) }}</td></tr>
        <tr><td>Gift wrap</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->gift_wrap_total, 2) }}</td></tr>
        @if ((float) ($order->delivery_slot_fee ?? 0) > 0)
            <tr><td>Delivery slot{{ $order->delivery_slot_label ? ' ('.$order->delivery_slot_label.')' : '' }}</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->delivery_slot_fee, 2) }}</td></tr>
        @endif
        <tr><td>Grand total</td><td style="text-align:right">{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency_code }}</td></tr>
    </table>

    @if ((float) $order->refunded_total > 0)
        <p class="meta">Refunded to date: {{ $order->currency_symbol }}{{ number_format((float) $order->refunded_total, 2) }}</p>
    @endif
</body>
</html>
