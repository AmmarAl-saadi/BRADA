@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-16">
        <h1 class="font-heading text-4xl">{{ __('cart.title') }}</h1>

        @if($cart->items->isEmpty())
            <div class="mt-12 border border-dashed border-line py-20 text-center">
                <p class="font-heading text-2xl">{{ __('cart.empty') }}</p>
                <p class="mt-2 text-sm text-muted">{{ __('cart.empty_hint') }}</p>
                <a href="{{ route('store.shop') }}" class="btn-primary mt-8">{{ __('cart.continue_shopping') }}</a>
            </div>
        @else
            <div class="mt-10 grid gap-12 lg:grid-cols-[1.6fr_1fr]">
                <div>
                    <div class="border-t border-line">
                        @foreach($cart->items as $item)
                            @php($itemImg = $item->variant?->image ?: $item->product->main_image)
                            <div class="flex gap-4 border-b border-line py-6">
                                <a href="{{ $item->product->url }}" class="h-32 w-24 shrink-0 overflow-hidden rounded bg-canvas sm:h-40 sm:w-32">
                                    @if($itemImg)
                                        <img src="{{ media_url($itemImg) }}" alt="{{ $item->product->t('name') }}"
                                             class="h-full w-full {{ is_cutout_image($itemImg) ? 'object-contain p-2' : 'object-cover' }}">
                                    @endif
                                </a>

                                <div class="flex flex-1 flex-col justify-between">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <a href="{{ $item->product->url }}" class="font-medium hover:underline">{{ $item->product->t('name') }}</a>
                                            <p class="mt-1 text-xs text-muted">
                                                {{ collect([$item->variant?->color?->displayName(), $item->variant?->size?->name])->filter()->implode(' / ') }}
                                            </p>
                                            @if($item->variant && $item->variant->stock <= 3)
                                                <p class="mt-1 text-xs text-amber-700">{{ __('product.low_stock', ['count' => $item->variant->stock]) }}</p>
                                            @endif
                                        </div>
                                        <p class="whitespace-nowrap font-medium">{{ money($item->line_total) }}</p>
                                    </div>

                                    <div class="mt-4 flex items-center justify-between">
                                        <form method="POST" action="{{ route('cart.update', $item->id) }}" class="flex items-center border border-line" x-data>
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" name="quantity" value="{{ max(1, $item->quantity - 1) }}"
                                                    class="px-3 py-2 text-muted hover:text-ink" aria-label="{{ __('cart.decrease_quantity') }}">
                                                <x-icon name="minus" :size="13" />
                                            </button>
                                            <span class="w-9 text-center text-sm">{{ $item->quantity }}</span>
                                            <button type="submit" name="quantity" value="{{ min(20, $item->quantity + 1) }}"
                                                    class="px-3 py-2 text-muted hover:text-ink" aria-label="{{ __('cart.increase_quantity') }}">
                                                <x-icon name="plus" :size="13" />
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('cart.remove', $item->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="flex items-center gap-1.5 py-2 text-xs text-muted hover:text-ink">
                                                <x-icon name="trash" :size="14" /> {{ __('cart.remove') }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('store.shop') }}" class="mt-8 inline-flex items-center gap-2 text-sm link-underline">
                        <x-icon :name="is_rtl() ? 'chevron-right' : 'chevron-left'" :size="14" /> {{ __('cart.continue_shopping') }}
                    </a>
                </div>

                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="rounded-brand border border-line p-6">
                        <h2 class="font-heading text-xl">{{ __('checkout.summary') }}</h2>

                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">{{ __('cart.subtotal') }}</dt>
                                <dd>{{ money($summary['subtotal']) }}</dd>
                            </div>
                            @if($summary['discount'] > 0)
                                <div class="flex justify-between text-emerald-700">
                                    <dt>{{ __('cart.discount') }} @if($summary['coupon']) <span class="text-xs">({{ $summary['coupon']->code }})</span>@endif</dt>
                                    <dd>−{{ money($summary['discount']) }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <dt class="text-muted">{{ __('cart.shipping') }}</dt>
                                <dd>{{ $summary['shipping_cost'] > 0 ? money($summary['shipping_cost']) : __('cart.free') }}</dd>
                            </div>
                            @if($summary['tax'] > 0)
                                <div class="flex justify-between">
                                    <dt class="text-muted">{{ app(\App\Services\PricingService::class)->taxLabel() }}</dt>
                                    <dd>{{ money($summary['tax']) }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between border-t border-line pt-3 text-base font-medium">
                                <dt>{{ __('cart.total') }}</dt>
                                <dd>{{ money($summary['total']) }}</dd>
                            </div>
                        </dl>

                        <form method="POST" action="{{ route('cart.coupon') }}" class="mt-5">
                            @csrf
                            @if($cart->coupon_code)
                                <div class="flex items-center justify-between rounded-brand bg-canvas px-3 py-2 text-sm">
                                    <span class="font-medium">{{ $cart->coupon_code }}</span>
                                    <button type="submit" form="remove-coupon" class="text-xs text-muted underline">{{ __('cart.remove') }}</button>
                                </div>
                            @else
                                <label class="field-label" for="code">{{ __('cart.coupon') }}</label>
                                <div class="flex gap-2">
                                    <input id="code" name="code" class="field-input flex-1" placeholder="{{ __('cart.coupon_placeholder') }}">
                                    <button type="submit" class="btn-outline btn-sm">{{ __('cart.coupon_apply') }}</button>
                                </div>
                            @endif
                        </form>
                        @if($cart->coupon_code)
                            <form method="POST" action="{{ route('cart.coupon.remove') }}" id="remove-coupon">@csrf @method('DELETE')</form>
                        @endif

                        <div class="mt-5 border-t border-line pt-5" x-data="{ result: null }">
                            <p class="eyebrow mb-2">{{ __('cart.estimate_shipping') }}</p>
                            <form method="POST" action="{{ route('cart.shipping') }}" class="flex gap-2"
                                  @submit.prevent="fetch($event.target.action, { method: 'POST', body: new FormData($event.target), headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '{{ csrf_token() }}' } }).then(r => r.json()).then(d => result = d)">
                                @csrf
                                <select name="governorate" class="field-input flex-1">
                                    <option value="">{{ __('cart.governorate') }}</option>
                                    @foreach($governorates as $governorate)
                                        <option value="{{ $governorate }}" @selected(session('shipping_governorate') === $governorate)>{{ $governorate }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-outline btn-sm shrink-0 whitespace-nowrap">{{ __('cart.estimate') }}</button>
                            </form>
                            <p class="mt-2 text-xs text-muted" x-cloak x-show="result" x-text="result ? '{{ __('cart.shipping') }}: ' + result.shipping + ' · {{ __('cart.total') }}: ' + result.total : ''"></p>
                        </div>

                        <a href="{{ route('checkout.index') }}" class="btn-primary mt-6 w-full">{{ __('cart.checkout') }}</a>
                        <p class="mt-3 flex items-center justify-center gap-1.5 text-[0.8rem] text-muted">
                            <x-icon name="shield" :size="13" /> {{ __('checkout.secure_note') }}
                        </p>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection
