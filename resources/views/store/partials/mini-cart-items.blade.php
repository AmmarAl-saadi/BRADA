@if($cart->items->isEmpty())
    <div class="py-12 text-center">
        <p class="font-heading text-xl">{{ __('cart.empty') }}</p>
        <p class="mt-2 text-sm text-muted">{{ __('cart.empty_hint') }}</p>
        <a href="{{ route('store.shop') }}" class="btn-outline btn-sm mt-6">{{ __('cart.continue_shopping') }}</a>
    </div>
@else
    <ul class="divide-y divide-line">
        @foreach($cart->items as $item)
            @php($itemImg = $item->variant?->image ?: $item->product->main_image)
            <li class="flex gap-3 py-4">
                <a href="{{ $item->product->url }}" class="h-24 w-20 shrink-0 overflow-hidden rounded bg-canvas">
                    @if($itemImg)
                        <img src="{{ media_url($itemImg) }}" alt="{{ $item->product->t('name') }}"
                             class="h-full w-full {{ is_cutout_image($itemImg) ? 'object-contain p-1.5' : 'object-cover' }}">
                    @endif
                </a>
                <div class="flex flex-1 flex-col justify-between">
                    <div>
                        <p class="text-sm font-medium leading-snug">{{ $item->product->t('name') }}</p>
                        <p class="mt-1 text-xs text-muted">
                            {{ collect([$item->variant?->color?->displayName(), $item->variant?->size?->name])->filter()->implode(' / ') }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-muted">{{ $item->quantity }} × {{ money($item->variant?->effective_price ?? $item->product->base_price) }}</span>
                        <span class="font-medium">{{ money($item->line_total) }}</span>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    <div class="mt-4 flex items-center justify-between border-t border-line pt-4 text-sm">
        <span class="text-muted">{{ __('cart.subtotal') }}</span>
        <span class="font-medium">{{ money($summary['subtotal']) }}</span>
    </div>
    <p class="mt-1 text-xs text-muted">{{ __('cart.shipping_note') }}</p>
@endif
