@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-heading text-4xl">{{ __('checkout.title') }}</h1>
            <a href="{{ route('cart.index') }}" class="text-sm link-underline">{{ __('cart.title') }}</a>
        </div>

        <nav class="mt-4 flex flex-wrap gap-x-8 gap-y-2 text-xs uppercase tracking-wider text-muted" aria-label="{{ __('checkout.title') }}">
            <a href="#checkout-contact" class="text-ink transition hover:text-accent">1. {{ __('checkout.contact') }}</a>
            <a href="#checkout-shipping" class="transition hover:text-accent">2. {{ __('checkout.shipping') }}</a>
            <a href="#checkout-payment" class="transition hover:text-accent">3. {{ __('checkout.payment') }}</a>
            <a href="#checkout-review" class="transition hover:text-accent">4. {{ __('checkout.review') }}</a>
        </nav>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-9 grid gap-12 lg:grid-cols-[1.5fr_1fr]">
            @csrf
            <div class="space-y-10">
                {{-- 1. Contact --}}
                <section id="checkout-contact" class="scroll-mt-28">
                    <h2 class="font-heading text-2xl">{{ __('checkout.contact') }}</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="name">{{ __('checkout.name') }}</label>
                            <input id="name" name="name" required autocomplete="name" class="field-input"
                                   value="{{ old('name', auth()->user()->name ?? '') }}">
                            @error('name')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="phone">{{ __('checkout.phone') }}</label>
                            <input id="phone" name="phone" required autocomplete="tel" class="field-input"
                                   value="{{ old('phone', auth()->user()->phone ?? '') }}">
                            @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="field-label" for="email">{{ __('checkout.email') }}</label>
                            <input id="email" type="email" name="email" required autocomplete="email" class="field-input"
                                   value="{{ old('email', auth()->user()->email ?? '') }}">
                            @error('email')<p class="field-error">{{ $message }}</p>@enderror
                            <p class="field-hint">{{ __('checkout.confirmation_hint') }}</p>
                        </div>
                    </div>
                </section>

                {{-- 2. Shipping --}}
                <section id="checkout-shipping" class="scroll-mt-28">
                    <h2 class="font-heading text-2xl">{{ __('checkout.shipping') }}</h2>

                    @if($addresses->isNotEmpty())
                        <div class="mt-4 space-y-2" x-data="{ selected: null }">
                            <p class="text-xs uppercase tracking-wider text-muted">{{ __('checkout.saved_addresses') }}</p>
                            @foreach($addresses as $address)
                                <button type="button" class="flex w-full items-start gap-3 rounded-brand border border-line p-3 text-start text-sm hover:border-primary"
                                        @click="selected = {{ $address->id }};
                                            document.getElementById('name').value = @js($address->name);
                                            document.getElementById('phone').value = @js($address->phone);
                                            document.getElementById('governorate').value = @js($address->governorate);
                                            document.getElementById('city').value = @js($address->city);
                                            document.getElementById('line1').value = @js($address->line1);
                                            document.getElementById('line2').value = @js($address->line2);">
                                    <x-icon name="pin" :size="16" class="mt-0.5 text-muted" />
                                    <span>
                                        <span class="font-medium">{{ $address->label }}</span> — {{ $address->one_line }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="governorate">{{ __('checkout.governorate') }}</label>
                            <select id="governorate" name="governorate" required class="field-input">
                                <option value="">{{ __('cart.governorate') }}</option>
                                @foreach($governorates as $governorate)
                                    <option value="{{ $governorate }}" @selected(old('governorate') === $governorate)>{{ $governorate }}</option>
                                @endforeach
                            </select>
                            @error('governorate')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="city">{{ __('checkout.city') }}</label>
                            <input id="city" name="city" required class="field-input" value="{{ old('city') }}">
                            @error('city')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="field-label" for="line1">{{ __('checkout.line1') }}</label>
                            <input id="line1" name="line1" required class="field-input" value="{{ old('line1') }}">
                            @error('line1')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="field-label" for="line2">{{ __('checkout.line2') }}</label>
                            <input id="line2" name="line2" class="field-input" value="{{ old('line2') }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="field-label" for="notes">{{ __('checkout.notes') }}</label>
                            <textarea id="notes" name="notes" rows="3" class="field-input" placeholder="{{ __('checkout.notes_placeholder') }}">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    @auth
                        <label class="mt-4 flex items-center gap-2 text-sm">
                            <input type="checkbox" name="save_address" value="1" class="rounded border-line text-primary focus:ring-primary">
                            {{ __('checkout.save_address') }}
                        </label>
                    @endauth
                </section>

                {{-- 3. Payment --}}
                <section id="checkout-payment" class="scroll-mt-28">
                    <h2 class="font-heading text-2xl">{{ __('checkout.payment') }}</h2>
                    <div class="mt-5 space-y-3" x-data="{ method: '{{ old('payment_method', $methods[0]['key']) }}' }">
                        @foreach($methods as $method)
                            <label class="flex cursor-pointer items-start gap-3 rounded-brand border p-4 transition"
                                   :class="method === '{{ $method['key'] }}' ? 'border-primary bg-canvas' : 'border-line'">
                                <input type="radio" name="payment_method" value="{{ $method['key'] }}" class="mt-1 text-primary focus:ring-primary"
                                       x-model="method" @checked(old('payment_method', $methods[0]['key']) === $method['key'])>
                                <span class="flex-1">
                                    <span class="block text-sm font-medium">{{ $method['label'] }}</span>
                                    @if($method['instructions'])
                                        <span class="mt-1 block text-xs leading-relaxed text-muted">{{ $method['instructions'] }}</span>
                                    @endif
                                    @if($method['key'] === 'bank_transfer' && setting('payments.bank_details'))
                                        <span class="mt-2 block whitespace-pre-line rounded bg-surface p-2 text-xs text-muted">{{ setting('payments.bank_details') }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
                </section>

                {{-- 4. Review --}}
                <section id="checkout-review" class="scroll-mt-28">
                    <h2 class="font-heading text-2xl">{{ __('checkout.review') }}</h2>
                    <ul class="mt-4 divide-y divide-line border-y border-line">
                        @foreach($cart->items as $item)
                            <li class="flex items-center justify-between gap-4 py-3 text-sm">
                                <span>
                                    {{ $item->product->t('name') }}
                                    <span class="text-muted">× {{ $item->quantity }}</span>
                                </span>
                                <span>{{ money($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <label class="mt-5 flex items-start gap-2 text-sm">
                        <input type="checkbox" name="accept_terms" value="1" required class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                        <span>
                            {{ __('checkout.accept_terms_prefix') }}
                            <a href="{{ route('store.page', 'terms') }}" target="_blank" rel="noopener" class="underline decoration-line underline-offset-4 transition hover:text-accent hover:decoration-accent">{{ __('checkout.terms_link') }}</a>
                            {{ __('checkout.and') }}
                            <a href="{{ route('store.page', 'privacy') }}" target="_blank" rel="noopener" class="underline decoration-line underline-offset-4 transition hover:text-accent hover:decoration-accent">{{ __('checkout.privacy_link') }}</a>.
                        </span>
                    </label>
                    @error('accept_terms')<p class="field-error">{{ $message }}</p>@enderror

                    <button type="submit" class="btn-primary mt-6 w-full">{{ __('checkout.place_order') }}</button>
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted">
                        <x-icon name="shield" :size="13" /> {{ __('checkout.secure_note') }}
                    </p>
                </section>
            </div>

            {{-- Summary --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="rounded-brand border border-line p-6">
                    <h2 class="font-heading text-xl">{{ __('checkout.summary') }}</h2>

                    <div class="mt-4 space-y-3">
                        @foreach($cart->items as $item)
                            @php($itemImg = $item->variant?->image ?: $item->product->main_image)
                            <div class="flex gap-3">
                                <div class="h-16 w-14 shrink-0 overflow-hidden rounded bg-canvas">
                                    @if($itemImg)
                                        <img src="{{ media_url($itemImg) }}" alt="{{ $item->product->t('name') }}"
                                             class="h-full w-full {{ is_cutout_image($itemImg) ? 'object-contain p-1' : 'object-cover' }}">
                                    @endif
                                </div>
                                <div class="flex-1 text-xs">
                                    <p class="font-medium leading-snug">{{ $item->product->t('name') }}</p>
                                    <p class="mt-0.5 text-muted">{{ collect([$item->variant?->color?->displayName(), $item->variant?->size?->name])->filter()->implode(' / ') }}</p>
                                    <p class="mt-0.5 text-muted">× {{ $item->quantity }}</p>
                                </div>
                                <p class="text-xs font-medium">{{ money($item->line_total) }}</p>
                            </div>
                        @endforeach
                    </div>

                    <dl class="mt-5 space-y-2.5 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">{{ __('cart.subtotal') }}</dt><dd>{{ money($summary['subtotal']) }}</dd></div>
                        @if($summary['discount'] > 0)
                            <div class="flex justify-between text-emerald-700"><dt>{{ __('cart.discount') }}</dt><dd>−{{ money($summary['discount']) }}</dd></div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('cart.shipping') }}</dt>
                            <dd>{{ $summary['shipping_cost'] > 0 ? money($summary['shipping_cost']) : __('cart.free') }}</dd>
                        </div>
                        @if($summary['shipping_rate']?->delivery_time)
                            <p class="text-xs text-muted">{{ __('checkout.delivery_time') }}: {{ $summary['shipping_rate']->delivery_time }}</p>
                        @endif
                        @if($summary['tax'] > 0)
                            <div class="flex justify-between"><dt class="text-muted">{{ app(\App\Services\PricingService::class)->taxLabel() }}</dt><dd>{{ money($summary['tax']) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-line pt-3 text-base font-medium">
                            <dt>{{ __('cart.total') }}</dt><dd>{{ money($summary['total']) }}</dd>
                        </div>
                    </dl>

                    @if($summary['coupon'])
                        <p class="mt-3 rounded bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                            {{ $summary['coupon']->code }} — {{ $summary['coupon']->name }}
                        </p>
                    @endif
                </div>

                <p class="mt-4 text-xs leading-relaxed text-muted">
                    {{ __('checkout.summary_terms_prefix') }}
                    <a href="{{ route('store.page', 'terms') }}" target="_blank" rel="noopener" class="underline decoration-line underline-offset-4 transition hover:text-accent hover:decoration-accent">{{ __('checkout.terms_link') }}</a>
                    {{ __('checkout.and') }}
                    <a href="{{ route('store.page', 'privacy') }}" target="_blank" rel="noopener" class="underline decoration-line underline-offset-4 transition hover:text-accent hover:decoration-accent">{{ __('checkout.privacy_link') }}</a>.
                </p>
            </aside>
        </form>
    </div>
@endsection
