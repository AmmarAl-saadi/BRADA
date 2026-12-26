@props(['product', 'eager' => false])

@php
    $main = $product->main_image;
    $hover = $product->hover_image;
    $url = $product->url;
    $mainCutout = is_cutout_image($main);
    $hoverCutout = is_cutout_image($hover);
@endphp

<article class="group">
    <div class="relative overflow-hidden border border-line bg-canvas transition duration-500 group-hover:border-accent">
        <a href="{{ $url }}" class="block aspect-editorial">
            @if($main)
                <img src="{{ media_url($main) }}" alt="{{ $product->t('name') }}"
                     loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
                     class="h-full w-full transition duration-[900ms] group-hover:scale-[1.04] {{ $mainCutout ? 'object-contain p-4 drop-shadow-[0_14px_18px_rgba(33,23,16,0.12)]' : 'object-cover' }} {{ $hover ? 'group-hover:opacity-0' : '' }}">
            @else
                <div class="flex h-full items-center justify-center bg-canvas p-6 text-center text-xs uppercase tracking-[0.24em] text-muted">
                    {{ $product->t('name') }}
                </div>
            @endif
            @if($hover)
                <img src="{{ media_url($hover) }}" alt="" loading="lazy" decoding="async" aria-hidden="true"
                     class="absolute inset-0 h-full w-full opacity-0 transition duration-[900ms] group-hover:scale-[1.04] group-hover:opacity-100 {{ $hoverCutout ? 'object-contain p-4 drop-shadow-[0_14px_18px_rgba(33,23,16,0.12)]' : 'object-cover' }}">
            @endif
        </a>

        <div class="pointer-events-none absolute start-3 top-3 flex flex-col gap-1.5">
            @if($product->is_sold_out)
                <span class="pill bg-ink text-primary-fg">{{ __('shop.sold_out') }}</span>
            @elseif($product->is_new)
                <span class="pill bg-surface text-ink ring-1 ring-accent">{{ __('shop.new') }}</span>
            @endif
            @if($product->is_on_sale)
                <span class="pill bg-accent text-accent-fg">-{{ $product->discount_percent }}%</span>
            @endif
            @if($product->badge && ! $product->is_sold_out)
                <span class="pill bg-surface text-ink ring-1 ring-accent">{{ $product->t('badge') ?: $product->badge }}</span>
            @endif
        </div>

        @auth
            <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="absolute end-3 top-3">
                @csrf
                <button type="submit" aria-label="{{ __('product.wishlist') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-ink transition hover:bg-accent hover:text-accent-fg">
                    <x-icon name="heart" :size="17" />
                </button>
            </form>
        @endauth

        <div class="absolute inset-x-3 bottom-3 translate-y-2 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100">
            <a href="{{ $url }}" class="btn-primary btn-sm w-full">{{ __('shop.quick_view') }}</a>
        </div>
    </div>

    <div class="mt-4 space-y-2 text-center">
        @if($product->category)
            <p class="text-[0.7rem] uppercase tracking-[0.16em] text-muted">{{ $product->category->t('name') }}</p>
        @endif
        <h3 class="font-heading text-[1.15rem] leading-snug md:text-[1.25rem]">
            <a href="{{ $url }}" class="transition hover:text-accent">{{ $product->t('name') }}</a>
        </h3>
        <div class="flex items-baseline justify-center gap-2">
            <span class="text-[0.95rem] tracking-wide">{{ money($product->base_price) }}</span>
            @if($product->is_on_sale)
                <span class="text-[0.85rem] text-muted line-through">{{ money($product->compare_at_price) }}</span>
            @endif
        </div>
    </div>
</article>
