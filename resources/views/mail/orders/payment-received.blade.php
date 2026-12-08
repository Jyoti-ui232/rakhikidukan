<x-mail::message>
# Payment confirmed

We verified payment for order **{{ $order->order_number }}**.

**Amount:** {{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency_code }}

We will prepare your gift for shipping next.

<x-mail::button :url="url('/account/orders/'.$order->order_number)">
Track order
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
