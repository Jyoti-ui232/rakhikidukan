<x-mail::message>
# Order received

Thank you for ordering from **{{ config('app.name') }}**.

**Order:** {{ $order->order_number }}  
**Total:** {{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency_code }}  
**Payment:** {{ $order->payment_method }} ({{ $order->payment_status }})

@if ($order->awaitsOnlinePayment())
Please complete online payment to confirm dispatch readiness.
@endif

@foreach ($order->items as $item)
- {{ $item->name }} × {{ $item->qty }}
@endforeach

@if ($order->user_id)
<x-mail::button :url="url('/account/orders/'.$order->order_number)">
View order
</x-mail::button>
@else
<x-mail::button :url="url('/checkout/confirmation/'.$order->order_number)">
Order confirmation
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
