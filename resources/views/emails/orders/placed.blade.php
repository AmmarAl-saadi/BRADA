<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:0;background:#faf9f7;font-family:Helvetica,Arial,sans-serif;color:#1c1917">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#faf9f7;padding:32px 16px">
        <tr>
            <td align="center">
                <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #e7e5e4">
                    <tr>
                        <td style="padding:28px 32px;border-bottom:1px solid #e7e5e4">
                            <p style="margin:0;font-size:18px;letter-spacing:4px;text-transform:uppercase">{{ setting('site.name') }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px">
                            <p style="margin:0 0 12px;font-size:15px">{{ __('emails.hello', ['name' => $order->customer_name]) }}</p>
                            <p style="margin:0 0 20px;color:#78716c;font-size:14px;line-height:1.6">
                                {{ $forManager ? __('emails.new_order_intro') : __('emails.thanks') }}
                            </p>

                            <p style="margin:0 0 4px;font-size:12px;text-transform:uppercase;letter-spacing:1px;color:#78716c">{{ __('checkout.order_number') }}</p>
                            <p style="margin:0 0 20px;font-size:18px;font-weight:bold">{{ $order->number }}</p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px">
                                <tr>
                                    <td style="padding:6px 0;color:#78716c">{{ __('emails.item') }}</td>
                                    <td style="padding:6px 0;color:#78716c" align="center">{{ __('emails.qty') }}</td>
                                    <td style="padding:6px 0;color:#78716c" align="right">{{ __('emails.price') }}</td>
                                </tr>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td style="padding:8px 0;border-top:1px solid #f5f5f4">
                                            {{ $item->name }}
                                            <span style="display:block;color:#a8a29e;font-size:11px">
                                                {{ collect([$item->color, $item->size])->filter()->implode(' / ') }}
                                            </span>
                                        </td>
                                        <td style="padding:8px 0;border-top:1px solid #f5f5f4" align="center">{{ $item->quantity }}</td>
                                        <td style="padding:8px 0;border-top:1px solid #f5f5f4" align="right">{{ money($item->total) }}</td>
                                    </tr>
                                @endforeach
                            </table>

                            <table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;margin-top:16px">
                                <tr><td style="padding:4px 0;color:#78716c">{{ __('emails.subtotal') }}</td><td align="right">{{ money($order->subtotal) }}</td></tr>
                                @if((float) $order->discount > 0)
                                    <tr><td style="padding:4px 0;color:#78716c">{{ __('emails.discount') }} {{ $order->coupon_code }}</td><td align="right">-{{ money($order->discount) }}</td></tr>
                                @endif
                                <tr><td style="padding:4px 0;color:#78716c">{{ __('emails.shipping') }}</td><td align="right">{{ money($order->shipping_cost) }}</td></tr>
                                @if((float) $order->tax > 0)
                                    <tr><td style="padding:4px 0;color:#78716c">{{ __('emails.tax') }}</td><td align="right">{{ money($order->tax) }}</td></tr>
                                @endif
                                <tr><td style="padding:10px 0 0;border-top:1px solid #e7e5e4;font-weight:bold">{{ __('emails.total') }}</td><td align="right" style="padding:10px 0 0;border-top:1px solid #e7e5e4;font-weight:bold">{{ money($order->total) }}</td></tr>
                            </table>

                            @php($ship = $order->shipping_address ?? [])
                            <p style="margin:24px 0 4px;font-size:12px;text-transform:uppercase;letter-spacing:1px;color:#78716c">{{ __('emails.shipping_to') }}</p>
                            <p style="margin:0;font-size:13px;line-height:1.6">
                                {{ $ship['name'] ?? $order->customer_name }}<br>
                                {{ collect([$ship['line1'] ?? null, $ship['line2'] ?? null, $ship['city'] ?? null, $ship['governorate'] ?? null])->filter()->implode(', ') }}<br>
                                {{ $ship['phone'] ?? $order->customer_phone }}
                            </p>

                            <p style="margin:24px 0 0">
                                <a href="{{ $forManager ? route('admin.orders.show', $order) : route('account.orders.show', $order) }}"
                                   style="display:inline-block;background:#1c1917;color:#ffffff;padding:12px 22px;text-decoration:none;font-size:13px">
                                    {{ $forManager ? __('emails.manage_order') : __('emails.view_order') }}
                                </a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px;border-top:1px solid #e7e5e4;color:#a8a29e;font-size:11px">
                            {{ setting('mail.order_footer') }} · {{ setting('site.name') }} · {{ setting('site.phone') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
