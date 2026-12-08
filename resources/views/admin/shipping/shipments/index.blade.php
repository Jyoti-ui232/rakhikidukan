@extends('layouts.admin')

@section('title', 'Shipments '.$order->order_number)

@section('content')
    <p class="mb-1"><a href="{{ route('admin.orders.show', $order) }}" class="small">&larr; Order {{ $order->order_number }}</a></p>
    <h1 class="h3 fw-bold mb-2">Shipments</h1>
    <p class="text-secondary">Never invent AWB/labels. Manual tracking attaches a real number; booking stores a label only after provider confirmation.</p>

    @can('orders.dispatch')
        <form method="POST" action="{{ route('admin.orders.shipments.store', $order) }}" class="rkd-surface p-3 mb-4 row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Courier</label>
                <select name="courier_id" class="form-select">
                    <option value="">—</option>
                    @foreach ($couriers as $courier)
                        <option value="{{ $courier->id }}">{{ $courier->name }} ({{ $courier->provider }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Notes</label>
                <input name="notes" class="form-control">
            </div>
            <div class="col-md-3"><button class="btn btn-rkd-maroon w-100" type="submit">Create draft shipment</button></div>
        </form>
    @endcan

    @foreach ($order->shipments as $shipment)
        <div class="rkd-surface p-4 mb-4">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                <div>
                    <strong>#{{ $shipment->id }}</strong>
                    <span class="badge text-bg-secondary">{{ $shipment->status }}</span>
                    @if ($shipment->booking_confirmed)
                        <span class="badge text-bg-success">booking confirmed</span>
                    @endif
                </div>
                <div class="small text-secondary">
                    {{ $shipment->courier?->name ?: 'No courier' }} ·
                    track {{ $shipment->tracking_number ?: '—' }}
                </div>
            </div>

            @if ($shipment->hasLabel())
                <p class="small mb-3">
                    Label:
                    @if ($shipment->label_url)
                        <a href="{{ $shipment->label_url }}" target="_blank" rel="noopener">Open label URL</a>
                    @elseif ($shipment->label_path)
                        {{ $shipment->label_path }}
                    @endif
                </p>
            @else
                <p class="small text-secondary mb-3">No label — booking not confirmed by a live provider.</p>
            @endif

            @can('orders.dispatch')
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('admin.orders.shipments.tracking', [$order, $shipment]) }}">
                            @csrf
                            <h3 class="h6">Attach real tracking (manual)</h3>
                            <input name="tracking_number" class="form-control mb-2" placeholder="AWB from courier portal" required>
                            <select name="courier_id" class="form-select mb-2">
                                <option value="">Keep courier</option>
                                @foreach ($couriers as $courier)
                                    <option value="{{ $courier->id }}" @selected($shipment->courier_id === $courier->id)>{{ $courier->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-secondary" type="submit">Save tracking</button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('admin.orders.shipments.book', [$order, $shipment]) }}">
                            @csrf
                            <h3 class="h6">Book with provider</h3>
                            <p class="small text-secondary">Refuses when provider is manual or unconfigured. Never fakes confirmation.</p>
                            <button class="btn btn-sm btn-rkd-maroon" type="submit">Attempt booking</button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.orders.shipments.events.store', [$order, $shipment]) }}" class="row g-2">
                    @csrf
                    <div class="col-md-3"><input name="status" class="form-control form-control-sm" placeholder="status" required></div>
                    <div class="col-md-4"><input name="description" class="form-control form-control-sm" placeholder="description"></div>
                    <div class="col-md-3"><input name="location" class="form-control form-control-sm" placeholder="location"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100" type="submit">Add event</button></div>
                </form>
            @endcan

            <ul class="small mt-3 mb-0">
                @forelse ($shipment->events as $event)
                    <li>
                        <strong>{{ $event->status }}</strong>
                        {{ $event->description }}
                        @if ($event->location) @ {{ $event->location }} @endif
                        <span class="text-secondary">· {{ optional($event->occurred_at)->timezone(config('app.timezone'))->format('d M Y H:i') }}</span>
                    </li>
                @empty
                    <li class="text-secondary">No tracking events yet.</li>
                @endforelse
            </ul>
        </div>
    @endforeach
@endsection
