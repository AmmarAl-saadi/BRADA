<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1917; }
        .muted { color: #78716c; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: start; padding: 6px 8px; border-bottom: 1px solid #e7e5e4; }
        th { font-size: 9px; text-transform: uppercase; letter-spacing: 0.06em; color: #78716c; }
        .total { text-align: end; font-weight: bold; }
        h1 { font-size: 20px; letter-spacing: 0.12em; text-transform: uppercase; margin: 0; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; }
        .box { padding: 8px 10px; background: #faf9f7; }
        .right { text-align: end; }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <h1>{{ setting('site.name') }}</h1>
            <p class="muted" style="margin:4px 0 0">{{ setting('site.address') }}</p>
            <p class="muted" style="margin:2px 0 0">{{ setting('site.phone') }} · {{ setting('site.email') }}</p>
        </div>
        <div class="right">
            <p style="margin:0;font-size:16px;font-weight:bold">{{ __('orders.invoice') }}</p>
            <p style="margin:4px 0 0">{{ $order->number }}</p>
            <p class="muted" style="margin:2px 0 0">{{ $order->placed_at?->format('d M Y') }}</p>
            <p class="muted" style="margin:2px 0 0">{{ strtoupper($order->payment_status) }}</p>
        </div>
    </div>

    <table style="margin-top:18px">
        <tr>
            <td style="width:50%;vertical-align:top;border:0">
                <p style="margin:0;font-size:9px;text-transform:uppercase;color:#78716c">{{ __('orders.bill_to') }}</p>
                @php($address = $order->billing_address ?? [])
                <p style="margin:4px 0 0;font-weight:bold">{{ $order->customer_name }}</p>
                <p class="muted" style="margin:2px 0 0">{{ $order->email }}</p>
                <p class="muted" style="margin:2px 0 0">{{ $order->customer_phone }}</p>
                <p class="muted" style="margin:2px 0 0">
                    {{ collect([$address['line1'] ?? null, $address['line2'] ?? null, $address['city'] ?? null, $address['governorate'] ?? null])->filter()->implode(', ') }}
                </p>
            </td>
            <td style="width:50%;vertical-align:top;border:0" class="right">
                <p style="margin:0;font-size:9px;text-transform:uppercase;color:#78716c">{{ __('orders.ship_to') }}</p>
                @php($ship = $order->shipping_address ?? [])
                <p style="margin:4px 0 0">{{ $ship['name'] ?? $order->customer_name }}</p>
                <p class="muted" style="margin:2px 0 0">{{ $ship['phone'] ?? '' }}</p>
                <p class="muted" style="margin:2px 0 0">
                    {{ collect([$ship['line1'] ?? null, $ship['line2'] ?? null, $ship['city'] ?? null, $ship['governorate'] ?? null])->filter()->implode(', ') }}
                </p>
            </td>
        </tr>
    </table>

    <table style="margin-top:16px">
        <thead>
            <tr>
                <th>{{ __('orders.item') }}</th>
                <th>{{ __('orders.sku') }}</th>
                <th>{{ __('orders.qty') }}</th>
                <th class="right">{{ __('orders.unit_price') }}</th>
                <th class="right">{{ __('orders.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        {{ $item->name }}
                        <span class="muted" style="display:block;font-size:9px">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }}</span>
                    </td>
                    <td class="muted">{{ $item->sku }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td class="right">{{ money($item->price) }}</td>
                    <td class="right">{{ money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top:12px;width:45%;margin-inline-start:auto">
        <tr><td class="muted" style="border:0">{{ __('cart.subtotal') }}</td><td class="right" style="border:0">{{ money($order->subtotal) }}</td></tr>
        @if((float) $order->discount > 0)
            <tr><td class="muted" style="border:0">{{ __('cart.discount') }} {{ $order->coupon_code }}</td><td class="right" style="border:0">−{{ money($order->discount) }}</td></tr>
        @endif
        <tr><td class="muted" style="border:0">{{ __('cart.shipping') }}</td><td class="right" style="border:0">{{ money($order->shipping_cost) }}</td></tr>
        @if((float) $order->tax > 0)
            <tr><td class="muted" style="border:0">{{ app(\App\Services\PricingService::class)->taxLabel() }}</td><td class="right" style="border:0">{{ money($order->tax) }}</td></tr>
        @endif
        <tr><td style="border-top:1px solid #1c1917;font-weight:bold">{{ __('cart.total') }}</td><td class="right" style="border-top:1px solid #1c1917;font-weight:bold">{{ money($order->total) }}</td></tr>
    </table>

    @if($order->notes)
        <div class="box" style="margin-top:18px">
            <p style="margin:0;font-size:9px;text-transform:uppercase;color:#78716c">{{ __('checkout.notes') }}</p>
            <p style="margin:4px 0 0">{{ $order->notes }}</p>
        </div>
    @endif

    <p class="muted" style="margin-top:24px;font-size:9px">{{ setting('mail.order_footer') }}</p>
</body>
</html>
