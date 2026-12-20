@php
    $products = $products ?? collect();
    $rackItems = [];

    foreach ($products as $product) {
        $main = $product->main_image;
        $images = $main ? [['url' => media_url($main), 'color' => null]] : [];
        $colors = [];

        $activeVariants = $product->variants
            ->where('is_active', true)
            ->filter(fn ($variant) => $variant->color);

        foreach ($activeVariants->groupBy('color_id') as $colorId => $variants) {
            $variant = $variants->first();
            $imageVariant = $variants->first(fn ($v) => $v->image);
            $image = $imageVariant ? media_url($imageVariant->image) : null;

            if ($image && ! in_array($image, array_column($images, 'url'), true)) {
                $images[] = ['url' => $image, 'color' => (int) $colorId];
            }

            $colors[] = [
                'id' => (int) $colorId,
                'name' => $variant->color->name,
                'hex' => $variant->color->hex,
                'price' => money($variant->effective_price),
                'image' => $image,
                'inStock' => $variants->contains(fn ($v) => $v->stock > 0),
            ];
        }

        $rackItems[] = [
            'id' => $product->id,
            'name' => $product->t('name'),
            'category' => $product->category?->t('name'),
            'url' => $product->url,
            'short' => $product->t('short_description'),
            'price' => money($product->base_price),
            'compare' => $product->is_on_sale ? money($product->compare_at_price) : null,
            'discount' => $product->discount_percent,
            'soldOut' => $product->is_sold_out,
            'isNew' => $product->is_new,
            'badge' => $product->t('badge') ?: $product->badge,
            'image' => $main ? media_url($main) : null,
            'images' => $images,
            'colors' => $colors,
        ];
    }
@endphp

@if(count($rackItems))
    <div class="rack"
         x-data="rackRack(@js($rackItems), @js(['counter' => __('rack.counter')]))"
         tabindex="0"
         role="region"
         aria-roledescription="carousel"
         aria-label="{{ __('rack.region') }}"
         @keydown="onKeydown($event)">

        <div class="rack-stage" x-ref="stage"
             @pointerdown="onPointerDown($event)"
             @pointermove="onPointerMove($event)"
             @pointerup="onPointerUp($event)"
             @pointercancel="onPointerUp($event)"
             @wheel="onWheel($event)">
            @foreach($rackItems as $index => $item)
                <article class="rack-item" data-rack-index="{{ $index }}">
                    <button type="button" class="rack-card group" @click="onItemClick({{ $index }})">
                        <span class="relative block aspect-editorial overflow-hidden border border-line bg-canvas transition duration-500 group-hover:border-accent">
                            @forelse($item['images'] as $imgIndex => $img)
                                <img src="{{ $img['url'] }}" alt="{{ $item['name'] }}"
                                     loading="{{ $loop->parent->first && $imgIndex === 0 ? 'eager' : 'lazy' }}" decoding="async"
                                     class="rack-img"
                                     :class="visibleImage({{ $item['id'] }}, @js($img['url'])) ? 'is-active' : ''">
                            @empty
                                <span class="flex h-full items-center justify-center p-6 text-center text-xs uppercase tracking-[0.24em] text-muted">{{ $item['name'] }}</span>
                            @endforelse

                            <span class="pointer-events-none absolute start-3 top-3 flex flex-col items-start gap-1.5">
                                @if($item['soldOut'])
                                    <span class="pill bg-ink text-primary-fg">{{ __('shop.sold_out') }}</span>
                                @elseif($item['isNew'])
                                    <span class="pill bg-surface text-ink ring-1 ring-accent">{{ __('shop.new') }}</span>
                                @endif
                                @if($item['discount'])
                                    <span class="pill bg-accent text-accent-fg">-{{ $item['discount'] }}%</span>
                                @endif
                                @if($item['badge'] && ! $item['soldOut'])
                                    <span class="pill bg-surface text-ink ring-1 ring-accent">{{ $item['badge'] }}</span>
                                @endif
                            </span>
                        </span>

                        <span class="mt-4 block px-2 text-center">
                            @if($item['category'])
                                <span class="block text-[0.7rem] uppercase tracking-[0.16em] text-muted">{{ $item['category'] }}</span>
                            @endif
                            <span class="mt-1 block font-heading text-[1.2rem] leading-snug md:text-[1.35rem]">{{ $item['name'] }}</span>
                            <span class="mt-1.5 flex items-baseline justify-center gap-2">
                                <span class="text-[0.95rem] tracking-wide" x-text="priceForId({{ $item['id'] }})">{{ $item['price'] }}</span>
                                @if($item['compare'])
                                    <span class="text-[0.85rem] text-muted line-through">{{ $item['compare'] }}</span>
                                @endif
                            </span>
                        </span>
                    </button>
                </article>
            @endforeach
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-center gap-4">
            <button type="button" class="rack-control" @click="step(-1)" :disabled="! canPrev" aria-label="{{ __('rack.prev') }}">
                <x-icon name="chevron-left" :size="18" class="rtl:-scale-x-100" />
            </button>
            <p class="min-w-[5.5rem] text-center text-[0.8rem] tabular-nums tracking-[0.22em] text-muted" dir="ltr" aria-live="polite"
               x-text="counterText">{{ sprintf('%02d / %02d', 1, count($rackItems)) }}</p>
            <button type="button" class="rack-control" @click="step(1)" :disabled="! canNext" aria-label="{{ __('rack.next') }}">
                <x-icon name="chevron-right" :size="18" class="rtl:-scale-x-100" />
            </button>
        </div>
        <p class="mt-3 text-center text-[0.8rem] text-muted">{{ __('rack.hint') }}</p>

        {{-- Spotlight: a centred hero frame for the focused garment. --}}
        <template x-teleport="body">
            <div x-show="spotlight" x-cloak
                 class="rack-spotlight fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-6"
                 role="dialog" aria-modal="true" :aria-label="activeItem ? activeItem.name : ''"
                 @keydown.escape.window="closeSpotlight()"
                 @keydown="onDialogKeydown($event)"
                 @keydown.left.stop="onArrow(-1, $event)"
                 @keydown.right.stop="onArrow(1, $event)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div class="absolute inset-0 bg-espresso/80 backdrop-blur-sm" @click="closeSpotlight()" aria-hidden="true"></div>

                <div :id="uid + '-spot'" tabindex="-1"
                     class="rack-spot-frame relative z-10 grid max-h-[92vh] w-full max-w-5xl overflow-y-auto border border-accent bg-surface shadow-2xl outline-none md:grid-cols-[1.08fr_1fr] md:overflow-hidden">
                    <button type="button" class="rack-spot-close end-3 top-3 hidden md:inline-flex" @click="closeSpotlight()" aria-label="{{ __('rack.close') }}">
                        <x-icon name="close" :size="18" />
                    </button>

                    <div class="rack-spot-media relative aspect-editorial overflow-hidden bg-canvas md:aspect-auto md:min-h-[34rem]">
                        <template x-for="item in [activeItem]" :key="item.id">
                            <div class="absolute inset-0" x-transition.opacity.duration.400ms>
                                <template x-for="img in item.images" :key="img.url">
                                    <img :src="img.url" :alt="item.name" class="rack-img"
                                         :class="visibleImage(item.id, img.url) ? 'is-active' : ''">
                                </template>
                            </div>
                        </template>

                        <span class="pointer-events-none absolute start-4 top-4 flex flex-col items-start gap-1.5">
                            <span class="pill bg-ink text-primary-fg" x-show="activeItem && activeItem.soldOut">{{ __('shop.sold_out') }}</span>
                            <span class="pill bg-accent text-accent-fg" x-show="activeItem && activeItem.discount" x-text="activeItem ? '-' + activeItem.discount + '%' : ''"></span>
                        </span>

                        <button type="button" class="rack-spot-nav start-3 sm:start-4" @click="step(-1)" :disabled="! canPrev" aria-label="{{ __('rack.prev') }}">
                            <x-icon name="chevron-left" :size="20" class="rtl:-scale-x-100" />
                        </button>
                        <button type="button" class="rack-spot-nav end-3 sm:end-4" @click="step(1)" :disabled="! canNext" aria-label="{{ __('rack.next') }}">
                            <x-icon name="chevron-right" :size="20" class="rtl:-scale-x-100" />
                        </button>
                        <button type="button" class="rack-spot-close start-3 top-14 md:hidden" @click="closeSpotlight()" aria-label="{{ __('rack.close') }}">
                            <x-icon name="close" :size="18" />
                        </button>
                    </div>

                    <div class="flex flex-col p-6 sm:p-8 md:p-10">
                        <p class="eyebrow pe-12" x-show="activeItem && activeItem.category" x-text="activeItem ? activeItem.category : ''"></p>

                        <h3 class="mt-2 pe-10 font-heading text-3xl leading-tight md:text-4xl" x-text="activeItem ? activeItem.name : ''"></h3>

                        <div class="mt-3 flex flex-wrap items-baseline gap-3">
                            <span class="text-lg font-medium" x-text="activeItem ? priceFor(activeItem) : ''"></span>
                            <span class="text-sm text-muted line-through" x-show="activeItem && activeItem.compare" x-text="activeItem ? activeItem.compare : ''"></span>
                            <span class="pill bg-accent text-accent-fg" x-show="activeItem && activeItem.discount" x-text="activeItem ? '-' + activeItem.discount + '%' : ''"></span>
                        </div>

                        <p class="mt-4 text-[0.95rem] leading-relaxed text-muted" dir="auto"
                           x-show="activeItem && activeItem.short" x-text="activeItem ? activeItem.short : ''"></p>

                        <div class="mt-6" x-show="activeItem && activeItem.colors.length">
                            <div class="flex items-center justify-between gap-3">
                                <p class="eyebrow">{{ __('rack.colours') }}</p>
                                <span class="text-sm text-muted" x-text="colorFor(activeItem) ? colorFor(activeItem).name : ''"></span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2.5">
                                <template x-for="color in (activeItem ? activeItem.colors : [])" :key="activeItem.id + '-' + color.id">
                                    <button type="button" @click="selectColor(activeItem.id, color.id)"
                                            class="h-10 w-10 rounded-full border border-line transition"
                                            :class="String(selectedVariantByItemId[activeItem.id]) === String(color.id) ? 'ring-2 ring-primary ring-offset-2 ring-offset-surface' : ''"
                                            :style="'background-color: ' + (color.hex || '#ccc')"
                                            :title="color.name" :aria-label="color.name"
                                            :aria-pressed="String(selectedVariantByItemId[activeItem.id]) === String(color.id) ? 'true' : 'false'"></button>
                                </template>
                            </div>
                        </div>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <a :href="activeItem ? activeItem.url : '#'" class="btn-primary flex-1">{{ __('rack.view_product') }}</a>
                            <p class="text-center text-[0.82rem] tabular-nums tracking-[0.2em] text-muted sm:w-28" dir="ltr" aria-live="polite" x-text="counterText"></p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif
