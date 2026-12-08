@extends('layouts.storefront')

@section('title', 'Checkout — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="mb-4">
            <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ config('app.name') }}</p>
            <h1 class="h2 fw-bold mb-1">Checkout</h1>
            <p class="mb-0 text-secondary">Totals are recalculated on the server using published country prices for {{ $summary['country']['name'] }}.</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="row g-4">
            @csrf
            <input id="expected_grand_total" type="hidden" name="expected_grand_total" value="{{ $summary['grand_total'] }}">
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            <input type="hidden" name="shipping_country_iso2" value="{{ old('shipping_country_iso2', $summary['country']['iso2']) }}">

            <div class="col-lg-7">
                <section class="rkd-surface p-3 p-md-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Buyer</h2>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input id="email" type="email" name="email" class="form-control" required value="{{ old('email', auth()->user()->email ?? '') }}">
                    </div>
                </section>

                <section class="rkd-surface p-3 p-md-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Shipping address</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_first_name">First name</label>
                            <input id="shipping_first_name" name="shipping_first_name" class="form-control" required value="{{ old('shipping_first_name', $savedShipping->first_name ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_last_name">Last name</label>
                            <input id="shipping_last_name" name="shipping_last_name" class="form-control" required value="{{ old('shipping_last_name', $savedShipping->last_name ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_phone">Phone</label>
                            <input id="shipping_phone" name="shipping_phone" class="form-control" required value="{{ old('shipping_phone', $savedShipping->phone ?? '') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="shipping_line1">Address line 1</label>
                            <input id="shipping_line1" name="shipping_line1" class="form-control" required value="{{ old('shipping_line1', $savedShipping->line1 ?? '') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="shipping_line2">Address line 2</label>
                            <input id="shipping_line2" name="shipping_line2" class="form-control" value="{{ old('shipping_line2', $savedShipping->line2 ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_city">City</label>
                            <input id="shipping_city" name="shipping_city" class="form-control" required value="{{ old('shipping_city', $savedShipping->city ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_state">State / region</label>
                            <input id="shipping_state" name="shipping_state" class="form-control" value="{{ old('shipping_state', $savedShipping->state ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_postal_code">Postal code</label>
                            <input id="shipping_postal_code" name="shipping_postal_code" class="form-control" required value="{{ old('shipping_postal_code', $savedShipping->postal_code ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="shipping_country_display">Country</label>
                            <input id="shipping_country_display" class="form-control" value="{{ $summary['country']['name'] }}" disabled>
                        </div>
                        @auth
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_shipping_address" value="1" id="save_shipping_address" @checked(old('save_shipping_address'))>
                                    <label class="form-check-label" for="save_shipping_address">Save as default shipping address</label>
                                </div>
                            </div>
                        @endauth
                    </div>
                </section>

                <section class="rkd-surface p-3 p-md-4 mb-4" x-data="{ same: {{ old('billing_same_as_shipping', '1') === '0' ? 'false' : 'true' }} }">
                    <h2 class="h5 fw-bold mb-3">Billing</h2>
                    <input type="hidden" name="billing_same_as_shipping" :value="same ? 1 : 0">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="billing_same_as_shipping" x-model="same">
                        <label class="form-check-label" for="billing_same_as_shipping">Billing same as shipping</label>
                    </div>
                    <div class="row g-3" x-show="!same" x-cloak>
                        <div class="col-md-6">
                            <label class="form-label" for="billing_first_name">First name</label>
                            <input id="billing_first_name" name="billing_first_name" class="form-control" value="{{ old('billing_first_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="billing_last_name">Last name</label>
                            <input id="billing_last_name" name="billing_last_name" class="form-control" value="{{ old('billing_last_name') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="billing_line1">Address line 1</label>
                            <input id="billing_line1" name="billing_line1" class="form-control" value="{{ old('billing_line1') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="billing_line2">Address line 2</label>
                            <input id="billing_line2" name="billing_line2" class="form-control" value="{{ old('billing_line2') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="billing_city">City</label>
                            <input id="billing_city" name="billing_city" class="form-control" value="{{ old('billing_city') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="billing_state">State / region</label>
                            <input id="billing_state" name="billing_state" class="form-control" value="{{ old('billing_state') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="billing_postal_code">Postal code</label>
                            <input id="billing_postal_code" name="billing_postal_code" class="form-control" value="{{ old('billing_postal_code') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="billing_country_iso2">Country code</label>
                            <input id="billing_country_iso2" name="billing_country_iso2" class="form-control" value="{{ old('billing_country_iso2', $summary['country']['iso2']) }}">
                        </div>
                    </div>
                </section>

                <section class="rkd-surface p-3 p-md-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Delivery & payment</h2>
                    <div class="mb-3">
                        <label class="form-label" for="shipping_method">Shipping method</label>
                        <select id="shipping_method" name="shipping_method" class="form-select">
                            @foreach ($shippingOptions as $option)
                                <option value="{{ $option['code'] }}" @selected(old('shipping_method', $summary['shipping_code']) === $option['code'])>
                                    {{ $option['label'] }} — {{ $summary['currency_symbol'] }}{{ number_format((float) $option['amount'], $summary['decimal_places']) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="delivery_date">Preferred delivery date (optional)</label>
                        <input id="delivery_date" type="date" name="delivery_date" class="form-control" value="{{ old('delivery_date') }}">
                    </div>
                    @if (($deliverySlots ?? collect())->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label" for="delivery_slot_id">Delivery slot (optional)</label>
                            <select
                                id="delivery_slot_id"
                                name="delivery_slot_id"
                                class="form-select"
                                data-base-total="{{ $summary['grand_total'] }}"
                                data-symbol="{{ $summary['currency_symbol'] }}"
                                data-decimals="{{ $summary['decimal_places'] }}"
                            >
                                <option value="" data-charge="0">No time preference</option>
                                @foreach ($deliverySlots as $slot)
                                    <option value="{{ $slot->id }}" data-charge="{{ $slot->extra_charge }}" @selected((string) old('delivery_slot_id') === (string) $slot->id)>
                                        {{ $slot->label() }}@if ((float) $slot->extra_charge > 0) — +{{ $summary['currency_symbol'] }}{{ number_format((float) $slot->extra_charge, $summary['decimal_places']) }}@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label" for="order_gift_message">Order gift message</label>
                        <textarea id="order_gift_message" name="order_gift_message" class="form-control" rows="3" maxlength="1000">{{ old('order_gift_message') }}</textarea>
                    </div>
                    <fieldset class="mb-3">
                        <legend class="form-label">Payment method</legend>
                        @if ($codAllowed)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="pay_cod" value="cod" @checked(old('payment_method', 'cod') === 'cod')>
                                <label class="form-check-label" for="pay_cod">Cash on delivery (India)</label>
                            </div>
                        @endif
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="pay_razorpay" value="razorpay" @checked(old('payment_method', $codAllowed ? 'cod' : 'razorpay') === 'razorpay')>
                            <label class="form-check-label" for="pay_razorpay">Pay online (Razorpay)</label>
                        </div>
                    </fieldset>
                    <div class="mb-3">
                        <label class="form-label" for="notes">Order notes</label>
                        <textarea id="notes" name="notes" class="form-control" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="accept_terms" value="1" id="accept_terms" @checked(old('accept_terms')) required>
                        <label class="form-check-label" for="accept_terms">I confirm the destination, prices, and addresses are correct.</label>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <aside class="rkd-surface p-3 p-md-4 sticky-lg-top">
                    <h2 class="h5 fw-bold mb-3">Order summary</h2>
                    <ul class="list-unstyled small mb-3">
                        @foreach ($summary['items'] as $line)
                            <li class="d-flex justify-content-between gap-3 mb-2">
                                <span>{{ $line['product']->name }} × {{ $line['qty'] }}</span>
                                <span>{{ $summary['currency_symbol'] }}{{ number_format((float) $line['line_total'], $summary['decimal_places']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="row small mb-3">
                        <dt class="col-6">Subtotal</dt>
                        <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['subtotal'], $summary['decimal_places']) }}</dd>
                        @if ((float) $summary['discount'] > 0)
                            <dt class="col-6">Discount</dt>
                            <dd class="col-6 text-end">−{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['discount'], $summary['decimal_places']) }}</dd>
                        @endif
                        <dt class="col-6">{{ $summary['gift_wrap_label'] }}</dt>
                        <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['gift_wrap_total'], $summary['decimal_places']) }}</dd>
                        <dt class="col-6">{{ $summary['shipping_label'] }}</dt>
                        <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['shipping'], $summary['decimal_places']) }}</dd>
                        <dt class="col-6">{{ $summary['tax_label'] }}</dt>
                        <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['tax'], $summary['decimal_places']) }}</dd>
                        <dt class="col-6" id="checkout-slot-label" hidden>Delivery slot</dt>
                        <dd class="col-6 text-end" id="checkout-slot-fee" hidden></dd>
                        <dt class="col-6 fw-bold">Total</dt>
                        <dd class="col-6 text-end fw-bold" id="checkout-grand">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['grand_total'], $summary['decimal_places']) }}</dd>
                    </dl>
                    <button type="submit" class="btn btn-rkd-orange w-100">Place order</button>
                    <a href="{{ route('cart') }}" class="btn btn-outline-secondary w-100 mt-2">Back to cart</a>
                </aside>
            </div>
        </form>
    </div>
    @if (($deliverySlots ?? collect())->isNotEmpty())
        <script>
            (function () {
                var select = document.getElementById('delivery_slot_id');
                if (!select) return;
                var hidden = document.getElementById('expected_grand_total');
                var grand = document.getElementById('checkout-grand');
                var fee = document.getElementById('checkout-slot-fee');
                var label = document.getElementById('checkout-slot-label');
                function sync() {
                    var option = select.options[select.selectedIndex];
                    var charge = parseFloat(option && option.dataset.charge ? option.dataset.charge : '0') || 0;
                    var decimals = parseInt(select.dataset.decimals || '2', 10);
                    var baseCents = Math.round(parseFloat(select.dataset.baseTotal || '0') * 100);
                    var chargeCents = Math.round(charge * 100);
                    var total = ((baseCents + chargeCents) / 100).toFixed(decimals);
                    if (hidden) hidden.value = total;
                    if (grand) grand.textContent = (select.dataset.symbol || '') + total;
                    if (fee && label) {
                        var show = chargeCents > 0;
                        fee.hidden = !show;
                        label.hidden = !show;
                        fee.textContent = (select.dataset.symbol || '') + (chargeCents / 100).toFixed(decimals);
                    }
                }
                select.addEventListener('change', sync);
                sync();
            })();
        </script>
    @endif
@endsection
