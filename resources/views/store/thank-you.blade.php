@extends('layouts.store')

@section('content')
    <div class="container-page py-16 md:py-24" x-data x-init="localStorage.removeItem('cart-count')">
        <div class="mx-auto max-w-2xl text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                <x-icon name="check" :size="26" />
            </div>
            <h1 class="mt-6 font-heading text-4xl">{{ __('checkout.thank_you') }}</h1>
            <p class="mt-3 text-sm text-muted">{{ __('checkout.confirmation_sent', ['email' => $order->email]) }}</p>
            <p class="mt-6 inline-block rounded-brand bg-canvas px-5 py-3 font-mono text-sm">
                {{ __('checkout.order_number') }}: <strong>{{ $order->number }}</strong>
            </p>
        </div>

        <div class="mx-auto mt-12 max-w-2xl">
            <div class="rounded-brand border border-line">
                <div class="border-b border-line p-5">
                    <h2 class="font-heading text-xl">{{ __('checkout.summary') }}</h2>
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
                                <p class="mt-0.5 text-xs text-muted">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }} · × {{ $item->quantity }}</p>
                            </div>
                            <p class="text-sm">{{ money($item->total) }}</p>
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
                        <div class="flex justify-between"><dt class="text-muted">{{ app(\App\Services\PricingService::class)->taxLabel() }}</dt><dd>{{ money($order->tax) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-line pt-3 text-base font-medium"><dt>{{ __('cart.total') }}</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </div>

            <div class="mt-8 rounded-brand bg-canvas p-6">
                <h2 class="font-heading text-xl">{{ __('checkout.what_happens_next') }}</h2>
                <ol class="mt-4 space-y-3 text-sm text-muted">
                    <li class="flex gap-3"><span class="font-medium text-ink">1.</span>{{ __('checkout.next_step_1') }}</li>
                    <li class="flex gap-3"><span class="font-medium text-ink">2.</span>{{ __('checkout.next_step_2') }}</li>
                    <li class="flex gap-3"><span class="font-medium text-ink">3.</span>{{ __('checkout.next_step_3') }}</li>
                </ol>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('store.shop') }}" class="btn-primary">{{ __('cart.continue_shopping') }}</a>
                    @auth
                        <a href="{{ route('account.orders') }}" class="btn-outline">{{ __('account.orders') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
@endsection
