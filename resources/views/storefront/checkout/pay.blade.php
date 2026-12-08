@extends('layouts.storefront')

@section('title', 'Pay for '.$order->order_number.' — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="rkd-surface p-4 p-md-5 col-lg-7">
            <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ config('app.name') }}</p>
            <h1 class="h2 fw-bold mb-2">Pay online</h1>
            <p class="mb-4">Order <strong>{{ $order->order_number }}</strong> — {{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency_code }}</p>

            @if (session('cart_status'))
                <div class="alert alert-success" role="status">{{ session('cart_status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! $razorpayConfigured)
                <div class="alert alert-warning" role="status">
                    Online payment is not configured on this server yet. Your order remains
                    <strong>awaiting payment</strong> and will not be marked paid until Razorpay keys are set
                    and a verified payment completes.
                    @if ($gatewayError)
                        <div class="small mt-2">{{ $gatewayError }}</div>
                    @endif
                </div>
                <a href="{{ route('checkout.confirmation', $order) }}" class="btn btn-outline-secondary">View order confirmation</a>
            @else
                <p class="small text-secondary mb-4">Payment is captured only after Razorpay signature verification on our server.</p>
                <button type="button" id="rkd-razorpay-pay" class="btn btn-rkd-orange">Pay with Razorpay</button>
                <a href="{{ route('checkout.confirmation', $order) }}" class="btn btn-outline-secondary ms-2">Pay later</a>

                <form id="rkd-razorpay-verify" method="POST" action="{{ route('checkout.pay.verify', $order) }}" class="d-none">
                    @csrf
                    <input type="hidden" name="razorpay_order_id" id="razorpay_order_id" value="{{ $order->razorpay_order_id }}">
                    <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id" value="">
                    <input type="hidden" name="razorpay_signature" id="razorpay_signature" value="">
                </form>

                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                <script>
                    (function () {
                        const options = {
                            key: @json($razorpayKeyId),
                            amount: @json((int) round(((float) $order->grand_total) * 100)),
                            currency: @json($order->currency_code),
                            name: @json(config('app.name')),
                            description: @json('Order '.$order->order_number),
                            order_id: @json($order->razorpay_order_id),
                            prefill: {
                                name: @json(trim(($order->shipping_snapshot['first_name'] ?? '').' '.($order->shipping_snapshot['last_name'] ?? ''))),
                                email: @json($order->customerEmail()),
                                contact: @json($order->shipping_snapshot['phone'] ?? ''),
                            },
                            handler: function (response) {
                                document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
                                document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                                document.getElementById('razorpay_signature').value = response.razorpay_signature;
                                document.getElementById('rkd-razorpay-verify').submit();
                            },
                            theme: { color: '#6b1d2a' },
                        };

                        document.getElementById('rkd-razorpay-pay').addEventListener('click', function () {
                            const rzp = new Razorpay(options);
                            rzp.open();
                        });
                    })();
                </script>
            @endif
        </div>
    </div>
@endsection
