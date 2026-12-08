<x-mail::message>
# Your order has shipped

**Order:** {{ $order->order_number }}

@if ($order->tracking_number)
**Tracking:** {{ $order->tracking_number }}
@if ($order->tracking_courier)
 ({{ $order->tracking_courier }})
@endif
@endif

@if ($order->tracking_url)
<x-mail::button :url="$order->tracking_url">
Track shipment
</x-mail::button>
@elseif ($order->user_id)
<x-mail::button :url="url('/account/orders/'.$order->order_number)">
View order
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
