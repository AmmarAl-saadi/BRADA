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

    // Pick readable ink for a colour tag paper.
    $inkFor = function (?string $hex): string {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return '#201811';
        }
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return $luminance > 0.6 ? '#201811' : '#fbf6ec';
    };

    foreach ($products as $product) {
        $main = $product->main_image ? media_url($product->main_image) : '';
        $productImages = $product->images ?? collect();
        $unassigned = $productImages->filter(fn ($img) => blank($img->color_id));
        $productFront = optional($unassigned->firstWhere('kind', 'front'))->path;
        $productBack = optional($unassigned->firstWhere('kind', 'back'))->path;
        $productProfile = optional($unassigned->firstWhere('kind', 'profile'))->path;

        $activeVariants = $product->variants
            ->where('is_active', true)
            ->filter(fn ($variant) => $variant->color);
        $groups = $activeVariants->groupBy('color_id');
        $colors = [];

        foreach ($groups as $colorId => $variants) {
            $variant = $variants->first();
            $images = $productImages->where('color_id', (int) $colorId)->values();

            $front = optional($images->firstWhere('kind', 'front'))->path;
            $back = optional($images->firstWhere('kind', 'back'))->path;
            $profile = optional($images->firstWhere('kind', 'profile'))->path;

            // Legacy rows have no kind on their first image: use it as the front.
            // Never promote a back or profile shot to the front view.
            if (! $front) {
                $front = optional($images->first(fn ($img) => blank($img->kind) || $img->kind === 'front'))->path;
            }
            // Single-colour products can use the unassigned product images.
            if ($groups->count() === 1) {
                $front = $front ?: $productFront;
                $back = $back ?: $productBack;
                $profile = $profile ?: $productProfile;
            }

            $colors[] = [
                'id' => (int) $colorId,
                'name' => $variant->color->name,
                'hex' => $variant->color->hex,
                'price' => money($variant->effective_price),
                'in_stock' => $variants->contains(fn ($v) => $v->stock > 0 && $v->is_active),
                'front_image' => $front ? media_url($front) : $main,
                'back_image' => $back ? media_url($back) : null,
                'profile_image' => $profile ? media_url($profile) : null,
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
            'profile_image' => $productProfile ? media_url($productProfile) : null,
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

                {{-- Top chrome rail with wall-mount end brackets. --}}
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
                                <svg viewBox="0 0 120 120" focusable="false" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="rack-wood-{{ $index }}" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="#a87446"/>
                                            <stop offset=".55" stop-color="#764b25"/>
                                            <stop offset="1" stop-color="#4e2f16"/>
                                        </linearGradient>
                                        <linearGradient id="rack-chrome-{{ $index }}" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0" stop-color="#d4cfc7"/>
                                            <stop offset=".38" stop-color="#6b665f"/>
                                            <stop offset=".68" stop-color="#b8b3ab"/>
                                            <stop offset="1" stop-color="#35312d"/>
                                        </linearGradient>
                                    </defs>
                                    {{-- Slim steel swivel hook anchored to the rail (no protruding wooden wings outside the collar) --}}
                                    <path d="M60 72 V34 C60 24 60 18 60 14 C60 6 65.5 2.5 72 2.5 C78.5 2.5 83.5 7.5 83.5 14 C83.5 20.5 79 25.5 72.5 25.5 C69 25.5 66 23.5 64 21" fill="none" stroke="url(#rack-chrome-{{ $index }})" stroke-width="3.4" stroke-linecap="round"/>
                                    <rect x="55.5" y="67" width="9" height="8" rx="2.5" fill="url(#rack-chrome-{{ $index }})"/>
                                    {{-- Subtle inner wooden neck block tucked strictly behind the collar opening --}}
                                    <path d="M60 73 C48 73 36 80 26 98 L94 98 C84 80 72 73 60 73 Z" fill="url(#rack-wood-{{ $index }})"/>
                                    <path d="M60 76 C50 76 40 82 32 95" fill="none" stroke="rgba(255,238,212,0.32)" stroke-width="1.6" stroke-linecap="round"/>
                                </svg>
                            </div>

                            <button type="button" class="rack-card"
                                    @click="onItemClick({{ $index }})"
                                    @pointerenter="onItemEnter({{ $index }}, $event)"
                                    @pointerleave="onItemLeave({{ $index }}, $event)"
                                    @focus="onItemFocus({{ $index }})"
                                    aria-label="{{ $item['title'] }}">
                                <span class="rack-shadow" aria-hidden="true"></span>
                                <span class="rack-flip" data-flip>
                                    <span class="rack-face rack-face--front" data-face="front">
                                        <img class="rack-img" data-layer="base" src="{{ $firstFront }}" alt="{{ $item['title'] }}"
                                             loading="{{ $index === 0 ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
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

                {{-- Subtle studio floor shadow grounding the garment cluster --}}
                <div class="rack-floor-shadow" aria-hidden="true"></div>

                {{-- Side arrows: physically left / right; logical prev / next follow the page direction. --}}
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

                {{-- Below-rail readout: quiet gallery label + centered pill CTA. --}}
                <div class="rack-readout" aria-live="polite">
                    <template x-for="item in [activeItem]" :key="item ? item.id : 'empty'">
                        <div class="rack-readout-inner">
                            <p class="rack-readout-line">
                                <span x-text="item ? item.title : ''"></span>
                                <template x-if="item && colorFor(item) && colorFor(item).name">
                                    <span> &mdash; <span x-text="colorFor(item).name"></span></span>
                                </template>
                            </p>
                            <div class="rack-readout-actions">
                                <button type="button" class="rack-cta" data-no-drag @click.stop="openSpotlight()">
                                    <span x-text="labels.see"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <p class="rack-counter" dir="ltr" x-text="counterText">{{ sprintf('%02d / %02d', count($rackItems) > 2 ? (int) floor((count($rackItems) - 1) / 2) + 1 : 1, count($rackItems)) }}</p>
            </div>

            {{-- Thin marquee ticker under the rail. --}}
            <div class="rack-marquee" aria-hidden="true">
                <div class="rack-marquee-track">
                    <span>{{ $marquee }}</span>
                    <span>{{ $marquee }}</span>
                </div>
            </div>

            {{-- Quick-view spotlight over the live rail. --}}
            <template x-teleport="body">
                <div x-show="spotlight" x-cloak
                     class="rack-spot"
                     role="dialog" aria-modal="true"
                     :aria-label="activeItem ? activeItem.title : ''"
                     @keydown.escape.window="closeSpotlight()"
                     @keydown="onDialogKeydown($event)"
                     x-transition:enter="rack-spot-t"
                     x-transition:enter-start="rack-spot-t--enter"
                     x-transition:enter-end="rack-spot-t--in"
                     x-transition:leave="rack-spot-t"
                     x-transition:leave-start="rack-spot-t--in"
                     x-transition:leave-end="rack-spot-t--leave">

                    <div class="rack-spot-backdrop" @click="closeSpotlight()" aria-hidden="true"></div>

                    <div :id="uid + '-spot'" tabindex="-1" class="rack-spot-ui">
                        <button type="button" class="rack-spot-close" @click.stop="closeSpotlight()" aria-label="{{ __('rack.close') }}">
                            <span>{{ __('rack.close_short') }}</span>
                            <span aria-hidden="true">&times;</span>
                        </button>

                        <button type="button" class="rack-spot-arrow rack-spot-arrow--left"
                                @click.stop="onArrow(-1, $event)"
                                :disabled="{{ is_rtl() ? '!canNext' : '!canPrev' }}"
                                aria-label="{{ is_rtl() ? __('rack.next') : __('rack.prev') }}">
                            <x-icon name="chevron-left" :size="22" />
                        </button>
                        <button type="button" class="rack-spot-arrow rack-spot-arrow--right"
                                @click.stop="onArrow(1, $event)"
                                :disabled="{{ is_rtl() ? '!canPrev' : '!canNext' }}"
                                aria-label="{{ is_rtl() ? __('rack.prev') : __('rack.next') }}">
                            <x-icon name="chevron-right" :size="22" />
                        </button>

                        <div class="rack-spot-media">
                            <div class="rack-spot-hanger" aria-hidden="true">
                                <svg viewBox="0 0 120 120" focusable="false" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="rack-wood-spot" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="#a87446"/>
                                            <stop offset=".55" stop-color="#764b25"/>
                                            <stop offset="1" stop-color="#4e2f16"/>
                                        </linearGradient>
                                        <linearGradient id="rack-chrome-spot" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0" stop-color="#d4cfc7"/>
                                            <stop offset=".38" stop-color="#6b665f"/>
                                            <stop offset=".68" stop-color="#b8b3ab"/>
                                            <stop offset="1" stop-color="#35312d"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M60 72 V34 C60 24 60 18 60 14 C60 6 65.5 2.5 72 2.5 C78.5 2.5 83.5 7.5 83.5 14 C83.5 20.5 79 25.5 72.5 25.5 C69 25.5 66 23.5 64 21" fill="none" stroke="url(#rack-chrome-spot)" stroke-width="3.4" stroke-linecap="round"/>
                                    <rect x="55.5" y="67" width="9" height="8" rx="2.5" fill="url(#rack-chrome-spot)"/>
                                    <path d="M60 73 C48 73 36 80 26 98 L94 98 C84 80 72 73 60 73 Z" fill="url(#rack-wood-spot)"/>
                                    <path d="M60 76 C50 76 40 82 32 95" fill="none" stroke="rgba(255,238,212,0.32)" stroke-width="1.6" stroke-linecap="round"/>
                                </svg>
                            </div>

                            <div class="rack-spot-flip" data-flip>
                                <span class="rack-face rack-face--front" data-face="front">
                                    <img class="rack-img" data-layer="base" alt="" draggable="false">
                                    <img class="rack-img rack-img--wipe" data-layer="wipe" alt="" aria-hidden="true" draggable="false">
                                </span>
                                <span class="rack-face rack-face--back" data-face="back">
                                    <img class="rack-img" data-layer="base" alt="" aria-hidden="true" draggable="false">
                                    <img class="rack-img rack-img--wipe" data-layer="wipe" alt="" aria-hidden="true" draggable="false">
                                </span>
                            </div>

                            {{-- Iconic hanging paper colorway tags inside the spotlight modal --}}
                            <div class="rack-spot-tags"
                                 x-show="activeItem && activeItem.colors.length > 1"
                                 role="group"
                                 aria-label="{{ __('rack.colours') }}">
                                <template x-for="(color, cIndex) in (activeItem ? activeItem.colors : [])"
                                          :key="(activeItem ? activeItem.id : '') + '-tag-' + color.id">
                                    <button type="button"
                                            class="rack-tag"
                                            :class="String(selectedVariantByItemId[activeItem.id]) === String(color.id) ? 'is-selected' : ''"
                                            :style="`--tag-color: ${color.hex || '#d9cfc0'}; --tag-ink: ${tagInk(color.hex)}; --drop: ${72 + (cIndex % 3) * 24}px;`"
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
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
@endif
