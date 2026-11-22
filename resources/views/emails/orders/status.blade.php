<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:0;background:#faf9f7;font-family:Helvetica,Arial,sans-serif;color:#1c1917">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px">
        <tr>
            <td align="center">
                <table width="520" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #e7e5e4">
                    <tr>
                        <td style="padding:28px 32px;border-bottom:1px solid #e7e5e4">
                            <p style="margin:0;font-size:18px;letter-spacing:4px;text-transform:uppercase">{{ setting('site.name') }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px">
                            <p style="margin:0 0 12px;font-size:15px">{{ __('emails.hello', ['name' => $order->customer_name]) }}</p>
                            <p style="margin:0 0 8px;font-size:20px">{{ __('emails.status_heading', ['status' => $order->statusEnum()->label()]) }}</p>
                            <p style="margin:0 0 20px;color:#78716c;font-size:13px">{{ __('checkout.order_number') }}: <strong>{{ $order->number }}</strong></p>

                            @if($order->tracking_number)
                                <p style="margin:0 0 20px;font-size:13px">
                                    {{ __('admin.tracking_number') }}: <strong>{{ $order->tracking_number }}</strong>
                                </p>
                            @endif

                            <p style="margin:0 0 24px;color:#78716c;font-size:13px;line-height:1.6">
                                {{ setting('mail.order_footer') }}
                            </p>

                            <a href="{{ route('account.orders.show', $order) }}"
                               style="display:inline-block;background:#1c1917;color:#ffffff;padding:12px 22px;text-decoration:none;font-size:13px">
                                {{ __('emails.view_order') }}
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
