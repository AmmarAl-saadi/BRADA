@php
    $products = $products ?? collect();
    $rackItems = [];
    $rackLabels = [
        'counter' => __('rack.counter'),
        'see' => __('rack.see_availability'),
        'front' => __('rack.front'),
        'back' => __('rack.back'),
    ];
    $marquee = __('rack.marquee');

    foreach ($products as $product) {
        $main = $product->main_image ? media_url($product->main_image) : '';
        $productImages = $product->images ?? collect();
        $primaryColorId = optional($productImages->firstWhere('is_main', true))->color_id
            ?? optional($productImages->first())->color_id;

        $unassigned = $productImages->filter(fn ($img) => blank($img->color_id));
        $productFront = optional($unassigned->firstWhere('kind', 'front'))->path;
        $productBack = optional($unassigned->firstWhere('kind', 'back'))->path;

        $activeVariants = $product->variants
            ->where('is_active', true)
            ->filter(fn ($variant) => $variant->color);
        $groups = $activeVariants->groupBy('color_id');

        // Guarantee the product's primary hero colorway appears first on the rail
        if ($primaryColorId && $groups->has($primaryColorId)) {
            $primaryGroup = $groups->pull($primaryColorId);
            $groups = collect([$primaryColorId => $primaryGroup])->union($groups);
        }

        $colors = [];
        foreach ($groups as $colorId => $variants) {
            $variant = $variants->first();
            $images = $productImages->where('color_id', (int) $colorId)->values();

            $front = optional($images->firstWhere('kind', 'front'))->path
                ?: optional($images->first(fn ($img) => blank($img->kind) || $img->kind === 'front'))->path;
            $back = optional($images->firstWhere('kind', 'back'))->path;

            if ($groups->count() === 1) {
                $front = $front ?: $productFront;
                $back = $back ?: $productBack;
            }

            $colors[] = [
                'id' => (int) $colorId,
                'name' => $variant->color->displayName(),
                'hex' => $variant->color->hex,
                'price' => money($variant->effective_price),
                'in_stock' => $variants->contains(fn ($v) => $v->stock > 0 && $v->is_active),
                'front_image' => $front ? media_url($front) : $main,
                'back_image' => $back ? media_url($back) : null,
            ];
        }

        $rackItems[] = [
            'id' => $product->id,
            'title' => $product->t('name'),
            'category' => $product->category?->t('name'),
            'url' => $product->url,
            'price' => money($product->base_price),
            'compare' => $product->is_on_sale ? money($product->compare_at_price) : null,
            'discount' => $product->discount_percent,
            'in_stock' => $product->variants->contains(fn ($v) => $v->stock > 0 && $v->is_active),
            'sold_out' => $product->is_sold_out,
            'front_image' => $main,
            'back_image' => $productBack ? media_url($productBack) : null,
            'colors' => $colors,
        ];
    }
@endphp

@if(count($rackItems))
    <div class="rack-belt">
        <div class="rack"
             x-data="rackRack(@js($rackItems), @js($rackLabels))"
             @keydown="onKeydown($event)"
             @resize.window="onWindowResize()">

            <div class="rack-stage" x-ref="stage"
                 :class="{ 'is-spotlight': spotlight }"
                 tabindex="0"
                 role="region"
                 aria-roledescription="carousel"
                 aria-label="{{ __('rack.region') }}"
                 @pointerdown="onPointerDown($event)"
                 @pointermove="onPointerMove($event)"
                 @pointerup="onPointerUp($event)"
                 @pointercancel="onPointerUp($event)"
                 @pointerenter="onStageEnter($event)"
                 @pointerleave="onStageLeave($event)"
                 @wheel="onWheel($event)">

                {{-- Architectural brushed-steel rail with flanged wall-mount brackets --}}
                <div class="rack-rail" aria-hidden="true">
                    <span class="rack-rail-pipe"></span>
                    <span class="rack-rail-bracket rack-rail-bracket--start"></span>
                    <span class="rack-rail-bracket rack-rail-bracket--end"></span>
                </div>

                @foreach($rackItems as $index => $item)
                    @php
                        $firstColor = $item['colors'][0] ?? null;
                        $firstFront = ($firstColor['front_image'] ?? '') ?: $item['front_image'];
                        $firstBack = ($firstColor['back_image'] ?? '') ?: (count($item['colors']) <= 1 ? ($item['back_image'] ?? '') : '');
                    @endphp
                    <article class="rack-item" data-rack-index="{{ $index }}">
                        <div class="rack-swing">
                            <div class="rack-hanger" aria-hidden="true">
                                <svg viewBox="0 0 80 56" focusable="false" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="rack-chrome-{{ $index }}" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0" stop-color="#e5e0d8"/>
                                            <stop offset=".45" stop-color="#7c766e"/>
                                            <stop offset="1" stop-color="#2e2a26"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M40 48 V15 C40 9.5 43.2 6.5 47.2 6.5 C51.2 6.5 54 9.5 54 13.5 C54 17 51.4 19.6 47.8 19.6 C45.5 19.6 43.8 18.5 42.6 17" fill="none" stroke="url(#rack-chrome-{{ $index }})" stroke-width="2.5" stroke-linecap="round"/>
                                </svg>
                            </div>

                            <button type="button" class="rack-card"
                                    @click="onItemClick({{ $index }}, $event)"
                                    @pointerenter="onItemEnter({{ $index }}, $event)"
                                    @focus="onItemFocus({{ $index }})"
                                    aria-label="{{ $item['title'] }}">
                                <span class="rack-flip" data-flip>
                                    <span class="rack-face rack-face--front" data-face="front">
                                        <img class="rack-img" data-layer="base" src="{{ $firstFront }}" alt="{{ $item['title'] }}"
                                             loading="{{ $index === 3 ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
                                        <img class="rack-img rack-img--wipe" data-layer="wipe" alt="" aria-hidden="true" draggable="false">
                                    </span>
                                    <span class="rack-face rack-face--back" data-face="back">
                                        <img class="rack-img" data-layer="base" alt="" aria-hidden="true"
                                             @if($firstBack) src="{{ $firstBack }}" @endif loading="lazy" decoding="async" draggable="false">
                                        <img class="rack-img rack-img--wipe" data-layer="wipe" alt="" aria-hidden="true" draggable="false">
                                    </span>
                                </span>
                            </button>
                        </div>
                    </article>
                @endforeach

                {{-- Mobile navigation arrows (hidden on desktop to match reference video) --}}
                <button type="button" class="rack-arrow rack-arrow--left" data-no-drag
                        @click.stop="onArrow(-1, $event)"
                        :disabled="{{ is_rtl() ? '!canNext' : '!canPrev' }}"
                        aria-label="{{ is_rtl() ? __('rack.next') : __('rack.prev') }}">
                    <x-icon name="chevron-left" :size="20" />
                </button>
                <button type="button" class="rack-arrow rack-arrow--right" data-no-drag
                        @click.stop="onArrow(1, $event)"
                        :disabled="{{ is_rtl() ? '!canPrev' : '!canNext' }}"
                        aria-label="{{ is_rtl() ? __('rack.prev') : __('rack.next') }}">
                    <x-icon name="chevron-right" :size="20" />
                </button>

                {{-- Below-rail readout: quiet caption tracking under opened garment + centered SEE AVAILABILITY --}}
                <div class="rack-readout" aria-live="polite">
                    <div class="rack-readout-inner">
                        <p class="rack-readout-line" x-ref="caption">
                            <span x-text="activeItem ? activeItem.title : ''"></span>
                            <template x-if="activeItem && colorFor(activeItem) && colorFor(activeItem).name">
                                <span> &mdash; <span x-text="colorFor(activeItem).name"></span></span>
                            </template>
                        </p>
                        <div class="rack-readout-actions">
                            <button type="button" class="rack-cta" data-no-drag @click.stop="openSpotlight($event)">
                                <span x-text="labels.see"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <p class="rack-counter" dir="ltr" x-text="counterText">{{ sprintf('%02d / %02d', count($rackItems) > 2 ? (int) floor((count($rackItems) - 1) / 2) + 1 : 1, count($rackItems)) }}</p>
            </div>

            {{-- Continuous marquee ticker bar at bottom of the rack --}}
            <div class="rack-marquee" aria-hidden="true">
                <div class="rack-marquee-track">
                    <span>{{ $marquee }}</span>
                    <span>{{ $marquee }}</span>
                    <span>{{ $marquee }}</span>
                    <span>{{ $marquee }}</span>
                </div>
            </div>

            {{-- Seamless Flying Spotlight View over blurred live rail --}}
            <template x-teleport="body">
                <div x-show="spotlight" x-cloak
                     class="rack-spot"
                     :class="{ 'is-settled': spotlightSettled }"
                     role="dialog" aria-modal="true"
                     :aria-label="activeItem ? activeItem.title : ''"
                     @keydown.escape.window="closeSpotlight()"
                     @keydown="onDialogKeydown($event)">

                    {{-- Hidden SVG clipPath animated at 60fps for organic liquid-drip color wash --}}
                    <svg class="rack-clip-defs" width="0" height="0" aria-hidden="true" focusable="false">
                        <defs>
                            <clipPath :id="uid + '-wave'" clipPathUnits="objectBoundingBox">
                                <path :id="uid + '-wave-path'" d="M0,1 L1,1 L1,1 L0,1 Z"></path>
                            </clipPath>
                        </defs>
                    </svg>

                    {{-- Blurred live rail backdrop with soft blurred garment silhouettes --}}
                    <div class="rack-spot-backdrop" @click="closeSpotlight()" aria-hidden="true">
                        <div class="rack-spot-ghosts">
                            @foreach($rackItems as $gIdx => $gItem)
                                @php($gImg = ($gItem['colors'][0]['front_image'] ?? '') ?: $gItem['front_image'])
                                <img src="{{ $gImg }}" alt="" loading="lazy" decoding="async"
                                     class="rack-spot-ghost"
                                     :class="activeIndex === {{ $gIdx }} ? 'is-current' : ''">
                            @endforeach
                        </div>
                    </div>

                    <div :id="uid + '-spot'" tabindex="-1" class="rack-spot-ui">
                        <button type="button" class="rack-spot-close" @click.stop="closeSpotlight()" aria-label="{{ __('rack.close') }}">
                            <span>{{ __('rack.close_short') }}</span>
                            <span aria-hidden="true">&times;</span>
                        </button>

                        <button type="button" class="rack-spot-arrow rack-spot-arrow--left"
                                @click.stop="onArrow(-1, $event)"
                                :disabled="{{ is_rtl() ? '!canNext' : '!canPrev' }}"
                                aria-label="{{ is_rtl() ? __('rack.next') : __('rack.prev') }}">
                            <x-icon name="chevron-left" :size="18" />
                        </button>
                        <button type="button" class="rack-spot-arrow rack-spot-arrow--right"
                                @click.stop="onArrow(1, $event)"
                                :disabled="{{ is_rtl() ? '!canPrev' : '!canNext' }}"
                                aria-label="{{ is_rtl() ? __('rack.prev') : __('rack.next') }}">
                            <x-icon name="chevron-right" :size="18" />
                        </button>

                        <div class="rack-spot-media">
                            <div class="rack-spot-flyer" :id="uid + '-flyer'">
                                <div class="rack-spot-flip" data-flip>
                                    <div class="rack-spot-hanger" aria-hidden="true">
                                        <svg viewBox="0 0 80 56" focusable="false" aria-hidden="true">
                                            <defs>
                                                <linearGradient id="rack-chrome-spot" x1="0" y1="0" x2="1" y2="1">
                                                    <stop offset="0" stop-color="#e5e0d8"/>
                                                    <stop offset=".45" stop-color="#7c766e"/>
                                                    <stop offset="1" stop-color="#2e2a26"/>
                                                </linearGradient>
                                            </defs>
                                            <path d="M40 48 V15 C40 9.5 43.2 6.5 47.2 6.5 C51.2 6.5 54 9.5 54 13.5 C54 17 51.4 19.6 47.8 19.6 C45.5 19.6 43.8 18.5 42.6 17" fill="none" stroke="url(#rack-chrome-spot)" stroke-width="2.5" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                    <span class="rack-face rack-face--front" data-face="front">
                                        <img class="rack-img" data-layer="base" alt="" draggable="false">
                                        <img class="rack-img rack-img--wipe" data-layer="wipe"
                                             :style="`clip-path: url(#${uid}-wave); -webkit-clip-path: url(#${uid}-wave);`"
                                             alt="" aria-hidden="true" draggable="false">
                                    </span>
                                    <span class="rack-face rack-face--back" data-face="back">
                                        <img class="rack-img" data-layer="base" alt="" aria-hidden="true" draggable="false">
                                        <img class="rack-img rack-img--wipe" data-layer="wipe"
                                             :style="`clip-path: url(#${uid}-wave); -webkit-clip-path: url(#${uid}-wave);`"
                                             alt="" aria-hidden="true" draggable="false">
                                    </span>
                                </div>
                            </div>

                            {{-- Compact die-cut retail hang-tags right beside the garment's shoulder --}}
                            <div class="rack-spot-tags"
                                 x-show="activeItem && activeItem.colors.length > 1"
                                 role="group"
                                 aria-label="{{ __('rack.colours') }}">
                                <template x-for="(color, cIndex) in (activeItem ? activeItem.colors : [])"
                                          :key="(activeItem ? activeItem.id : '') + '-tag-' + color.id">
                                    <button type="button"
                                            class="rack-tag"
                                            :class="{
                                                'is-selected': String(selectedVariantByItemId[activeItem.id]) === String(color.id),
                                                'is-swinging': String(swingingColorId) === String(color.id)
                                            }"
                                            :style="`--tag-color: ${color.hex || '#d9cfc0'}; --tag-ink: ${tagInk(color.hex)}; --drop: ${46 + (cIndex % 3) * 18}px; --stagger: ${cIndex * 65}ms;`"
                                            @click.stop="selectColor(activeItem.id, color.id)"
                                            :aria-pressed="String(selectedVariantByItemId[activeItem.id]) === String(color.id) ? 'true' : 'false'"
                                            :aria-label="color.name">
                                        <span class="rack-tag-string" aria-hidden="true"></span>
                                        <span class="rack-tag-paper">
                                            <span class="rack-tag-hole" aria-hidden="true"></span>
                                            <span class="rack-tag-text" x-text="(color.name || '').toUpperCase()"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rack-spot-bar">
                            <div class="rack-spot-head">
                                <h3 class="rack-spot-title" x-text="activeItem ? activeItem.title : ''"></h3>
                                <p class="rack-spot-sub">
                                    <span x-show="activeItem && colorFor(activeItem) && colorFor(activeItem).name"
                                          x-text="activeItem && colorFor(activeItem) ? colorFor(activeItem).name : ''"></span>
                                    <span class="rack-readout-dot" x-show="activeItem && colorFor(activeItem) && colorFor(activeItem).name" aria-hidden="true"></span>
                                    <span x-text="activeItem ? priceFor(activeItem) : ''"></span>
                                    <span class="rack-spot-soldout" x-show="activeItem && ! activeItem.in_stock">{{ __('shop.sold_out') }}</span>
                                </p>
                            </div>

                            <div class="rack-spot-controls" x-show="hasBack(activeItem)">
                                <div class="rack-seg" role="group" aria-label="{{ __('rack.side') }}">
                                    <span class="rack-seg-thumb" :class="activeItem && sideFor(activeItem.id) === 'back' ? 'is-back' : ''" aria-hidden="true"></span>
                                    <button type="button" @click="activeItem && setSide(activeItem.id, 'front')"
                                            :class="activeItem && sideFor(activeItem.id) === 'front' ? 'is-on' : ''"
                                            :aria-pressed="activeItem && sideFor(activeItem.id) === 'front' ? 'true' : 'false'">
                                        {{ __('rack.front') }}
                                    </button>
                                    <button type="button" @click="activeItem && setSide(activeItem.id, 'back')"
                                            :class="activeItem && sideFor(activeItem.id) === 'back' ? 'is-on' : ''"
                                            :aria-pressed="activeItem && sideFor(activeItem.id) === 'back' ? 'true' : 'false'">
                                        {{ __('rack.back') }}
                                    </button>
                                </div>
                            </div>

                            <a class="rack-spot-link" :href="productUrl(activeItem)" @click="closeSpotlight()">
                                <span>{{ __('rack.see_availability') }}</span>
                                <span aria-hidden="true">{!! is_rtl() ? '&#8598;' : '&#8599;' !!}</span>
                            </a>
                        </div>
                    </div>

                    {{-- Pinned bottom marquee ticker stays live during Spotlight (matches reference video) --}}
                    <div class="rack-marquee rack-marquee--spot" aria-hidden="true">
                        <div class="rack-marquee-track">
                            <span>{{ $marquee }}</span>
                            <span>{{ $marquee }}</span>
                            <span>{{ $marquee }}</span>
                            <span>{{ $marquee }}</span>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
@endif
