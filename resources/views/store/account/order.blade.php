@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <nav class="text-xs text-muted">
            <a href="{{ route('account.orders') }}" class="hover:text-ink">{{ __('account.orders') }}</a>
            <span class="mx-2">/</span><span class="text-ink">{{ $order->number }}</span>
        </nav>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-heading text-3xl md:text-4xl">{{ __('account.order', ['number' => $order->number]) }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('account.order_date') }}: {{ $order->placed_at?->format('d M Y, H:i') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($order->status === 'pending')
                    <form method="POST" action="{{ route('account.orders.cancel', $order) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                        @csrf
                        <button type="submit" class="btn-outline btn-sm">{{ __('account.cancel_order') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('account.orders.reorder', $order) }}">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">{{ __('account.reorder') }}</button>
                </form>
            </div>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1.6fr_1fr]">
            <div class="space-y-6">
                <div class="rounded-brand border border-line">
                    <div class="border-b border-line px-5 py-4">
                        <h2 class="font-heading text-xl">{{ __('account.items') }}</h2>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach($order->items as $item)
                            <li class="flex items-center gap-4 p-5">
                                <div class="h-20 w-16 shrink-0 overflow-hidden rounded bg-canvas">
                                    @if($item->image)
                                        <img src="{{ media_url($item->image) }}" alt="" class="h-full w-full object-cover">
                                    @endif
                                </div>
                                <div class="flex-1 text-sm">
                                    <p class="font-medium">{{ $item->name }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }} · {{ $item->sku }}</p>
                                    <p class="mt-1 text-xs text-muted">{{ money($item->price) }} × {{ $item->quantity }}</p>
                                </div>
                                <p class="text-sm font-medium">{{ money($item->total) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="space-y-2 border-t border-line p-5 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">{{ __('cart.subtotal') }}</dt><dd>{{ money($order->subtotal) }}</dd></div>
                        @if((float) $order->discount > 0)
                            <div class="flex justify-between text-emerald-700"><dt>{{ __('cart.discount') }}</dt><dd>−{{ money($order->discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-muted">{{ __('cart.shipping') }}</dt><dd>{{ (float) $order->shipping_cost > 0 ? money($order->shipping_cost) : __('cart.free') }}</dd></div>
                        @if((float) $order->tax > 0)
                            <div class="flex justify-between"><dt class="text-muted">{{ __('cart.tax') }}</dt><dd>{{ money($order->tax) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-line pt-3 font-medium"><dt>{{ __('cart.total') }}</dt><dd>{{ money($order->total) }}</dd></div>
                    </dl>
                </div>

                <div class="rounded-brand border border-line p-5">
                    <h2 class="font-heading text-xl">{{ __('account.timeline') }}</h2>
                    <ol class="mt-4 space-y-4">
                        @foreach($order->histories->sortBy('created_at') as $history)
                            <li class="flex gap-3 text-sm">
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary"></span>
                                <div>
                                    <p class="font-medium">{{ $history->statusEnum()->label() }}</p>
                                    <p class="text-xs text-muted">{{ $history->created_at->format('d M Y, H:i') }} @if($history->note) — {{ $history->note }} @endif</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>

            <aside class="space-y-4">
                <div class="rounded-brand border border-line p-5 text-sm">
                    <h2 class="font-heading text-lg">{{ __('account.delivery_address') }}</h2>
                    @php($address = $order->shipping_address ?? [])
                    <p class="mt-3 font-medium">{{ $address['name'] ?? $order->customer_name }}</p>
                    <p class="mt-0.5 text-muted">{{ $address['phone'] ?? $order->customer_phone }}</p>
                    <p class="mt-1 text-muted">
                        {{ collect([$address['line1'] ?? null, $address['line2'] ?? null, $address['city'] ?? null, $address['governorate'] ?? null])->filter()->implode(', ') }}
                    </p>
                    @if($order->tracking_number)
                        <p class="mt-3 text-xs"><span class="text-muted">Tracking:</span> {{ $order->tracking_number }}</p>
                    @endif
                </div>

                <div class="rounded-brand border border-line p-5 text-sm">
                    <h2 class="font-heading text-lg">{{ __('account.payment') }}</h2>
                    <p class="mt-3">{{ $order->paymentMethodLabel() }}</p>
                    <p class="mt-1 text-muted">{{ $order->paymentStatusEnum()->label() }}</p>
                    @php($bank = setting('payments.bank_details'))
                    @if($order->payment_method === 'bank_transfer' && $bank)
                        <p class="mt-3 whitespace-pre-line rounded bg-canvas p-2 text-xs text-muted">{{ $bank }}</p>
                    @endif
                </div>

                @if($order->notes)
                    <div class="rounded-brand border border-line p-5 text-sm">
                        <h2 class="font-heading text-lg">{{ __('checkout.notes') }}</h2>
                        <p class="mt-2 text-muted">{{ $order->notes }}</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
