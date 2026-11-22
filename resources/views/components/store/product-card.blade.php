@props(['product', 'eager' => false])

@php
    $main = $product->main_image;
    $hover = $product->hover_image;
    $url = $product->url;
@endphp

<article class="group">
    <div class="relative overflow-hidden rounded-brand bg-canvas">
        <a href="{{ $url }}" class="block aspect-editorial">
            @if($main)
                <img src="{{ media_url($main) }}" alt="{{ $product->t('name') }}"
                     loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
                     class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.03] {{ $hover ? 'group-hover:opacity-0' : '' }}">
            @else
                <div class="flex h-full items-center justify-center bg-canvas p-6 text-center text-xs uppercase tracking-widest text-muted">
                    {{ $product->t('name') }}
                </div>
            @endif
            @if($hover)
                <img src="{{ media_url($hover) }}" alt="" loading="lazy" decoding="async" aria-hidden="true"
                     class="absolute inset-0 h-full w-full object-cover opacity-0 transition duration-700 group-hover:scale-[1.03] group-hover:opacity-100">
            @endif
        </a>

        <div class="pointer-events-none absolute start-3 top-3 flex flex-col gap-1.5">
            @if($product->is_sold_out)
                <span class="pill bg-ink text-white">{{ __('shop.sold_out') }}</span>
            @elseif($product->is_new)
                <span class="pill bg-surface/95 text-ink">{{ __('shop.new') }}</span>
            @endif
            @if($product->is_on_sale)
                <span class="pill bg-accent text-accent-fg">-{{ $product->discount_percent }}%</span>
            @endif
            @if($product->badge && ! $product->is_sold_out)
                <span class="pill bg-surface/95 text-ink">{{ $product->badge }}</span>
            @endif
        </div>

        @auth
            <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="absolute end-3 top-3">
                @csrf
                <button type="submit" aria-label="{{ __('product.wishlist') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-surface/95 text-ink shadow-sm transition hover:bg-ink hover:text-white">
                    <x-icon name="heart" :size="17" />
                </button>
            </form>
        @endauth

        <div class="absolute inset-x-3 bottom-3 translate-y-2 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100">
            <a href="{{ $url }}" class="btn-primary btn-sm w-full">{{ __('shop.quick_view') }}</a>
        </div>
    </div>

    <div class="mt-3 space-y-1">
        <h3 class="text-sm font-medium leading-snug">
            <a href="{{ $url }}" class="hover:underline">{{ $product->t('name') }}</a>
        </h3>
        @if($product->category)
            <p class="text-xs text-muted">{{ $product->category->t('name') }}</p>
        @endif
        <div class="flex items-baseline gap-2">
            <span class="text-sm font-semibold">{{ money($product->base_price) }}</span>
            @if($product->is_on_sale)
                <span class="text-xs text-muted line-through">{{ money($product->compare_at_price) }}</span>
            @endif
        </div>
    </div>
</article>
