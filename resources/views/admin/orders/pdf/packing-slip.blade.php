<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1c1917; }
        .muted { color: #78716c; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { text-align: start; padding: 8px; border-bottom: 1px solid #e7e5e4; }
        th { font-size: 9px; text-transform: uppercase; letter-spacing: 0.06em; color: #78716c; }
        h1 { font-size: 22px; letter-spacing: 0.12em; text-transform: uppercase; margin: 0; }
        .check { width: 14px; height: 14px; border: 1px solid #a8a29e; display: inline-block; }
    </style>
</head>
<body>
    <table style="margin:0">
        <tr>
            <td style="border:0;padding:0">
                <h1>{{ setting('site.name') }}</h1>
                <p class="muted" style="margin:4px 0 0">{{ __('orders.packing_slip') }} · {{ $order->number }}</p>
            </td>
            <td style="border:0;padding:0;text-align:end">
                <p style="margin:0">{{ $order->placed_at?->format('d M Y') }}</p>
                <p class="muted" style="margin:2px 0 0">{{ $order->shipping_method }}</p>
                @if($order->tracking_number)
                    <p class="muted" style="margin:2px 0 0">{{ $order->tracking_number }}</p>
                @endif
            </td>
        </tr>
    </table>

    @php($ship = $order->shipping_address ?? [])
    <div style="margin-top:16px;padding:10px;background:#faf9f7">
        <p style="margin:0;font-size:9px;text-transform:uppercase;color:#78716c">{{ __('orders.ship_to') }}</p>
        <p style="margin:4px 0 0;font-weight:bold">{{ $ship['name'] ?? $order->customer_name }}</p>
        <p class="muted" style="margin:2px 0 0">{{ $ship['phone'] ?? $order->customer_phone }}</p>
        <p class="muted" style="margin:2px 0 0">
            {{ collect([$ship['line1'] ?? null, $ship['line2'] ?? null, $ship['city'] ?? null, $ship['governorate'] ?? null])->filter()->implode(', ') }}
        </p>
        @if($order->notes)
            <p class="muted" style="margin:6px 0 0">“{{ $order->notes }}”</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:24px"></th>
                <th>{{ __('orders.item') }}</th>
                <th>{{ __('orders.sku') }}</th>
                <th>{{ __('orders.qty') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td><span class="check"></span></td>
                    <td>
                        {{ $item->name }}
                        <span class="muted" style="display:block;font-size:9px">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }}</span>
                    </td>
                    <td class="muted">{{ $item->sku }}</td>
                    <td style="font-weight:bold">{{ $item->quantity }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="margin-top:24px;font-size:9px">
        {{ __('orders.packing_slip') }} — {{ setting('site.name') }} · {{ setting('site.phone') }}
    </p>
</body>
</html>
