<x-mail::message>
# Refund recorded

A refund has been recorded for order **{{ $order->order_number }}**.

**Amount:** {{ $order->currency_symbol }}{{ number_format((float) $refund->amount, 2) }} {{ $order->currency_code }}  
@if ($refund->reason)
**Reason:** {{ $refund->reason }}
@endif

This email confirms the ledger entry only. Gateway payout timing depends on your payment method.

@if ($order->user_id)
<x-mail::button :url="url('/account/orders/'.$order->order_number)">
View order
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
