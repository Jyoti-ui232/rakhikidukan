@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <p class="mb-1"><a href="{{ route('admin.orders.index') }}" class="small">&larr; All orders</a></p>
            <h1 class="h3 fw-bold mb-1">{{ $order->order_number }}</h1>
            <p class="mb-0 text-secondary text-capitalize">
                {{ $order->status }} · {{ $order->payment_method }} / {{ $order->payment_status }}
                · {{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}
            </p>
        </div>
        <div class="d-flex gap-2">
            @can('orders.view')
                <a href="{{ route('admin.orders.shipments.index', $order) }}" class="btn btn-outline-secondary btn-sm">Shipments</a>
            @endcan
            <a href="{{ route('admin.orders.invoice', $order) }}" class="btn btn-outline-secondary btn-sm" target="_blank">Invoice / print</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Line items (snapshots)</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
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
                                    <td>
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        @if ($item->variant)
                                            <div class="small text-secondary">{{ $item->variant->name }}</div>
                                        @endif
                                    </td>
                                    <td class="small">{{ $item->sku ?: '—' }}</td>
                                    <td>{{ $item->qty }}</td>
                                    <td>{{ $order->currency_symbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td>{{ $order->currency_symbol }}{{ number_format((float) $item->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="row small mt-3 mb-0">
                    <dt class="col-6">Subtotal</dt><dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->subtotal, 2) }}</dd>
                    <dt class="col-6">Discount</dt><dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->discount, 2) }}</dd>
                    <dt class="col-6">Shipping ({{ $order->shipping_method_label ?: $order->shipping_source }})</dt><dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->shipping, 2) }}</dd>
                    <dt class="col-6">Tax</dt><dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->tax, 2) }}</dd>
                    <dt class="col-6">Gift wrap</dt><dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->gift_wrap_total, 2) }}</dd>
                    <dt class="col-6 fw-bold">Grand total</dt><dd class="col-6 text-end fw-bold">{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}</dd>
                    @if ((float) $order->refunded_total > 0)
                        <dt class="col-6 text-danger">Refunded</dt><dd class="col-6 text-end text-danger">{{ $order->currency_symbol }}{{ number_format((float) $order->refunded_total, 2) }}</dd>
                    @endif
                </dl>
            </div>

            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Address snapshots</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h3 class="h6">Shipping</h3>
                        @php($ship = $order->shipping_snapshot)
                        <p class="mb-1">{{ $ship['first_name'] ?? '' }} {{ $ship['last_name'] ?? '' }}</p>
                        <p class="mb-1 small">{{ $ship['line1'] ?? '' }} {{ $ship['line2'] ?? '' }}</p>
                        <p class="mb-1 small">{{ $ship['city'] ?? '' }}, {{ $ship['state'] ?? '' }} {{ $ship['postal_code'] ?? '' }}</p>
                        <p class="mb-0 small">{{ $ship['country_iso2'] ?? '' }} · {{ $ship['phone'] ?? '' }}</p>
                    </div>
                    <div class="col-md-6">
                        <h3 class="h6">Billing</h3>
                        @php($bill = $order->billing_snapshot)
                        <p class="mb-1">{{ $bill['first_name'] ?? '' }} {{ $bill['last_name'] ?? '' }}</p>
                        <p class="mb-1 small">{{ $bill['line1'] ?? '' }} {{ $bill['line2'] ?? '' }}</p>
                        <p class="mb-1 small">{{ $bill['city'] ?? '' }}, {{ $bill['state'] ?? '' }} {{ $bill['postal_code'] ?? '' }}</p>
                        <p class="mb-0 small">{{ $bill['country_iso2'] ?? '' }} · {{ $bill['email'] ?? '' }}</p>
                    </div>
                </div>
                <p class="small text-secondary mt-3 mb-0">
                    Country snapshot: {{ $order->country_name }} ({{ $order->country_iso2 }}) ·
                    Currency {{ $order->currency_code }} {{ $order->currency_symbol }}
                    @if ($order->exchange_rate_used)
                        · FX {{ $order->exchange_rate_used }}
                    @endif
                    @if ($order->coupon_code)
                        · Coupon {{ $order->coupon_code }}
                    @endif
                </p>
            </div>

            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Payments &amp; refunds</h2>
                @forelse ($order->payments as $payment)
                    <div class="border-bottom pb-2 mb-2">
                        <div class="d-flex justify-content-between">
                            <strong class="text-capitalize">{{ $payment->gateway }}</strong>
                            <span>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }} · {{ $payment->status }}</span>
                        </div>
                        <div class="small text-secondary">
                            Gateway order: {{ $payment->gateway_order_id ?: '—' }} ·
                            Payment: {{ $payment->gateway_payment_id ?: '—' }}
                        </div>
                        @if ($payment->transactions->isNotEmpty())
                            <ul class="small mb-0 mt-1">
                                @foreach ($payment->transactions as $txn)
                                    <li>{{ $txn->type }} {{ number_format((float) $txn->amount, 2) }} — {{ $txn->status }} ({{ $txn->gateway_ref }})</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <p class="text-secondary small mb-3">No payment rows yet.</p>
                @endforelse

                @if ($order->refunds->isNotEmpty())
                    <h3 class="h6 mt-3">Refund history</h3>
                    <ul class="small mb-0">
                        @foreach ($order->refunds as $refund)
                            <li>
                                {{ $refund->currency_code }} {{ number_format((float) $refund->amount, 2) }}
                                · {{ $refund->status }} · {{ $refund->method }}
                                @if ($refund->reason) — {{ $refund->reason }} @endif
                                <span class="text-secondary">({{ optional($refund->refunded_at)->timezone(config('app.timezone'))->format('d M Y H:i') }})</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Status history</h2>
                <ul class="list-unstyled small mb-0">
                    @forelse ($order->statusHistories as $history)
                        <li class="mb-2">
                            <strong>{{ $history->from_status ?: '—' }} → {{ $history->to_status }}</strong>
                            @if ($history->to_payment_status)
                                <span class="text-secondary">(pay {{ $history->from_payment_status ?: '—' }} → {{ $history->to_payment_status }})</span>
                            @endif
                            <div class="text-secondary">
                                {{ optional($history->created_at)->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                · {{ $history->admin?->name ?: 'System' }}
                                @if ($history->note) — {{ $history->note }} @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-secondary">No status changes recorded yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Notes</h2>
                @can('orders.update')
                    <form method="POST" action="{{ route('admin.orders.notes.store', $order) }}" class="mb-3">
                        @csrf
                        <div class="mb-2">
                            <label for="body" class="form-label">Add note</label>
                            <textarea id="body" name="body" rows="2" class="form-control" required>{{ old('body') }}</textarea>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" id="is_customer_visible" name="is_customer_visible" @checked(old('is_customer_visible'))>
                            <label class="form-check-label" for="is_customer_visible">Visible to customer</label>
                        </div>
                        <button class="btn btn-rkd-maroon btn-sm" type="submit">Save note</button>
                    </form>
                @endcan
                <ul class="list-unstyled small mb-0">
                    @forelse ($order->adminNotes as $note)
                        <li class="mb-2 border-bottom pb-2">
                            <div>{{ $note->body }}</div>
                            <div class="text-secondary">
                                {{ $note->admin?->name ?: 'Admin' }} ·
                                {{ $note->created_at->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                @if ($note->is_customer_visible) · customer visible @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-secondary">No admin notes yet.</li>
                    @endforelse
                </ul>
                @if ($order->notes)
                    <p class="small mt-3 mb-0"><strong>Checkout note:</strong> {{ $order->notes }}</p>
                @endif
            </div>

            <div class="rkd-surface p-4">
                <h2 class="h5 fw-bold mb-3">Activity log</h2>
                <ul class="list-unstyled small mb-0">
                    @forelse ($activity as $row)
                        <li class="mb-2">
                            <strong>{{ $row->action }}</strong>
                            <span class="text-secondary">
                                · {{ $row->admin?->name ?: 'System' }}
                                · {{ optional($row->created_at)->timezone(config('app.timezone'))->format('d M Y H:i') }}
                            </span>
                        </li>
                    @empty
                        <li class="text-secondary">No activity entries for this order yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Customer</h2>
                @if ($order->user)
                    <p class="mb-1 fw-semibold">
                        @can('customers.view')
                            <a href="{{ route('admin.customers.show', $order->user) }}">{{ $order->user->name }}</a>
                        @else
                            {{ $order->user->name }}
                        @endcan
                    </p>
                    <p class="mb-1 small">{{ $order->user->email }}</p>
                    <p class="mb-0 small">{{ $order->user->phone ?: '—' }}</p>
                @else
                    <p class="mb-0">Guest · {{ $order->customerEmail() }}</p>
                @endif
                @if ($order->delivery_date || $order->delivery_slot_label)
                    <p class="mb-0 small mt-3">
                        @if ($order->delivery_date)
                            Delivery date {{ $order->delivery_date->format('d M Y') }}
                        @endif
                        @if ($order->delivery_slot_label)
                            · {{ $order->delivery_slot_label }}
                            @if ((float) $order->delivery_slot_fee > 0)
                                ({{ $order->currency_symbol }}{{ number_format((float) $order->delivery_slot_fee, 2) }})
                            @endif
                        @endif
                    </p>
                @endif
            </div>

            @can('orders.update')
                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Status transition</h2>
                    @if ($nextStatuses === [])
                        <p class="small text-secondary mb-0">No further status transitions from <span class="text-capitalize">{{ $order->status }}</span>.</p>
                    @else
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                            @csrf
                            <div class="mb-2">
                                <label for="status" class="form-label">Next status</label>
                                <select id="status" name="status" class="form-select" required>
                                    @foreach ($nextStatuses as $status)
                                        <option value="{{ $status }}">{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="status_note" class="form-label">Note</label>
                                <input id="status_note" name="note" type="text" class="form-control" value="{{ old('note') }}">
                            </div>
                            <div class="mb-2">
                                <label for="tracking_number_status" class="form-label">Tracking # (when shipping)</label>
                                <input id="tracking_number_status" name="tracking_number" type="text" class="form-control" value="{{ old('tracking_number', $order->tracking_number) }}">
                            </div>
                            <div class="mb-2">
                                <label for="tracking_courier_status" class="form-label">Courier</label>
                                <input id="tracking_courier_status" name="tracking_courier" type="text" class="form-control" value="{{ old('tracking_courier', $order->tracking_courier) }}">
                            </div>
                            <div class="mb-3">
                                <label for="tracking_url_status" class="form-label">Tracking URL</label>
                                <input id="tracking_url_status" name="tracking_url" type="url" class="form-control" value="{{ old('tracking_url', $order->tracking_url) }}">
                            </div>
                            <button class="btn btn-rkd-maroon btn-sm w-100" type="submit">Update status</button>
                        </form>
                    @endif
                </div>

                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Payment status</h2>
                    <form method="POST" action="{{ route('admin.orders.payment-status', $order) }}">
                        @csrf
                        <div class="mb-2">
                            <label for="payment_status" class="form-label">Status</label>
                            <select id="payment_status" name="payment_status" class="form-select" required>
                                @foreach (['awaiting_payment','pending','paid','failed','cancelled','partially_refunded','refunded'] as $status)
                                    <option value="{{ $status }}" @selected(old('payment_status', $order->payment_status) === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="payment_note" class="form-label">Note</label>
                            <input id="payment_note" name="note" type="text" class="form-control" value="{{ old('note') }}">
                        </div>
                        <button class="btn btn-outline-secondary btn-sm w-100" type="submit">Save payment status</button>
                    </form>
                </div>

                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Customer tracking</h2>
                    <form method="POST" action="{{ route('admin.orders.tracking', $order) }}">
                        @csrf
                        <div class="mb-2">
                            <label for="tracking_number" class="form-label">Tracking number</label>
                            <input id="tracking_number" name="tracking_number" type="text" class="form-control" value="{{ old('tracking_number', $order->tracking_number) }}">
                        </div>
                        <div class="mb-2">
                            <label for="tracking_courier" class="form-label">Courier</label>
                            <input id="tracking_courier" name="tracking_courier" type="text" class="form-control" value="{{ old('tracking_courier', $order->tracking_courier) }}">
                        </div>
                        <div class="mb-3">
                            <label for="tracking_url" class="form-label">Tracking URL</label>
                            <input id="tracking_url" name="tracking_url" type="url" class="form-control" value="{{ old('tracking_url', $order->tracking_url) }}">
                        </div>
                        <button class="btn btn-outline-secondary btn-sm w-100" type="submit">Save tracking</button>
                    </form>
                </div>
            @endcan

            @can('orders.refund')
                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Record refund</h2>
                    <p class="small text-secondary">Records refund history locally. Does not call Razorpay unless a gateway ref is pasted after a real refund.</p>
                    <form method="POST" action="{{ route('admin.orders.refunds.store', $order) }}">
                        @csrf
                        <div class="mb-2">
                            <label for="amount" class="form-label">Amount</label>
                            <input id="amount" name="amount" type="number" step="0.01" min="0.01" class="form-control" value="{{ old('amount') }}" required>
                        </div>
                        <div class="mb-2">
                            <label for="reason" class="form-label">Reason</label>
                            <input id="reason" name="reason" type="text" class="form-control" value="{{ old('reason') }}" required>
                        </div>
                        <div class="mb-2">
                            <label for="method" class="form-label">Method</label>
                            <input id="method" name="method" type="text" class="form-control" value="{{ old('method', 'manual') }}">
                        </div>
                        <div class="mb-3">
                            <label for="gateway_ref" class="form-label">Gateway ref</label>
                            <input id="gateway_ref" name="gateway_ref" type="text" class="form-control" value="{{ old('gateway_ref') }}">
                        </div>
                        <button class="btn btn-outline-danger btn-sm w-100" type="submit">Record refund</button>
                    </form>
                </div>
            @endcan

            @can('orders.update')
                @if (! in_array($order->status, ['cancelled', 'shipped', 'delivered'], true))
                    <div class="rkd-surface p-4">
                        <h2 class="h5 fw-bold mb-3">Cancel order</h2>
                        <p class="small text-secondary">Releases reserved stock or restocks committed sales.</p>
                        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order and release stock?');">
                            @csrf
                            <div class="mb-3">
                                <label for="cancel_reason" class="form-label">Reason</label>
                                <input id="cancel_reason" name="reason" type="text" class="form-control" required value="{{ old('reason') }}">
                            </div>
                            <button class="btn btn-outline-danger btn-sm w-100" type="submit">Cancel &amp; release stock</button>
                        </form>
                    </div>
                @endif
            @endcan
        </div>
    </div>
@endsection
