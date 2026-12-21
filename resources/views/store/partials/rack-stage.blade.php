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
                                <svg viewBox="0 0 300 176" focusable="false" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="rack-wood-{{ $index }}" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="#f0d5ae"/>
                                            <stop offset=".28" stop-color="#d3a774"/>
                                            <stop offset=".64" stop-color="#ad7e4c"/>
                                            <stop offset="1" stop-color="#7d5730"/>
                                        </linearGradient>
                                        <linearGradient id="rack-chrome-{{ $index }}" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0" stop-color="#ffffff"/>
                                            <stop offset=".3" stop-color="#b9b5ae"/>
                                            <stop offset=".55" stop-color="#f4f2ee"/>
                                            <stop offset=".8" stop-color="#807c75"/>
                                            <stop offset="1" stop-color="#4f4b46"/>
                                        </linearGradient>
                                    </defs>
                                    {{-- Chrome swivel hook looped over the rail --}}
                                    <path d="M150 104 V54 C150 42 150 36 150 30 C150 15 160 8 172 8 C185 8 194 17 194 30 C194 42 186 50 174 50 C168 50 163 47 160 43" fill="none" stroke="url(#rack-chrome-{{ $index }})" stroke-width="7" stroke-linecap="round"/>
                                    {{-- Contoured wooden shoulder body --}}
                                    <path d="M150 104 C130 104 108 108 88 114 C60 122 32 134 14 146 C2 153 6 165 19 162 C50 154 88 142 122 135 C134 132 143 131 150 131 C157 131 166 132 178 135 C212 142 250 154 281 162 C294 165 298 153 286 146 C268 134 240 122 212 114 C192 108 170 104 150 104 Z" fill="url(#rack-wood-{{ $index }})"/>
                                    <path d="M147 107.5 C129 107.5 109 111.5 89 117.5 C63 125 37 136 20 147" fill="none" stroke="rgba(255,247,232,.55)" stroke-width="2.4" stroke-linecap="round"/>
                                    <path d="M22 158.5 C54 151 92 139.5 126 132.5" fill="none" stroke="rgba(60,34,12,.35)" stroke-width="2.2" stroke-linecap="round"/>
                                    <path d="M278 158.5 C246 151 208 139.5 174 132.5" fill="none" stroke="rgba(60,34,12,.28)" stroke-width="2.2" stroke-linecap="round"/>
                                    {{-- Swivel ferrule --}}
                                    <rect x="140" y="96" width="20" height="13" rx="4" fill="url(#rack-chrome-{{ $index }})"/>
                                    <rect x="140" y="101.4" width="20" height="2" rx="1" fill="rgba(40,30,20,.4)"/>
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

                            @if(count($item['colors']))
                                <div class="rack-tags" :class="activeIndex === {{ $index }} ? 'is-on' : ''" role="group" aria-label="{{ __('rack.colours') }}">
                                    @foreach($item['colors'] as $cIndex => $color)
                                        <button type="button"
                                                class="rack-tag {{ $cIndex === 0 ? 'is-selected' : '' }}"
                                                data-no-drag
                                                style="--tag-color: {{ $color['hex'] ?: '#d9cfc0' }}; --tag-ink: {{ $inkFor($color['hex']) }}; --drop: {{ 10 + $cIndex * 16 }}px;"
                                                @click.stop="selectColor({{ $item['id'] }}, {{ $color['id'] }})"
                                                :class="String(selectedVariantByItemId[{{ $item['id'] }}]) === '{{ $color['id'] }}' ? 'is-selected' : ''"
                                                :aria-pressed="String(selectedVariantByItemId[{{ $item['id'] }}]) === '{{ $color['id'] }}' ? 'true' : 'false'"
                                                aria-label="{{ __('rack.color_tag', ['colour' => $color['name']]) }}">
                                            <span class="rack-tag-string" aria-hidden="true"></span>
                                            <span class="rack-tag-paper">
                                                <span class="rack-tag-hole" aria-hidden="true"></span>
                                                <span class="rack-tag-text">{{ mb_strtoupper($color['name']) }}</span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach

                {{-- Side arrows: physically left / right; logical prev / next follow the page direction. --}}
                <button type="button" class="rack-arrow rack-arrow--left" data-no-drag
                        @click="onArrow(-1, $event)"
                        :disabled="{{ is_rtl() ? '!canNext' : '!canPrev' }}"
                        aria-label="{{ is_rtl() ? __('rack.next') : __('rack.prev') }}">
                    <x-icon name="chevron-left" :size="20" />
                </button>
                <button type="button" class="rack-arrow rack-arrow--right" data-no-drag
                        @click="onArrow(1, $event)"
                        :disabled="{{ is_rtl() ? '!canPrev' : '!canNext' }}"
                        aria-label="{{ is_rtl() ? __('rack.prev') : __('rack.next') }}">
                    <x-icon name="chevron-right" :size="20" />
                </button>

                {{-- Below-rail readout: crossfades with the active piece. --}}
                <div class="rack-readout" aria-live="polite">
                    <template x-for="item in [activeItem]" :key="item ? item.id : 'empty'">
                        <div class="rack-readout-inner">
                            <p class="rack-readout-title" x-text="item ? item.title : ''"></p>
                            <p class="rack-readout-meta">
                                <span x-show="item && colorFor(item)" x-text="item && colorFor(item) ? colorFor(item).name : ''"></span>
                                <span class="rack-readout-dot" x-show="item && colorFor(item) && colorFor(item).name" aria-hidden="true"></span>
                                <span x-text="item ? priceFor(item) : ''"></span>
                            </p>
                            <div class="rack-readout-actions">
                                <div class="rack-seg rack-seg--rail" x-show="hasBack(activeItem)" role="group" aria-label="{{ __('rack.side') }}">
                                    <span class="rack-seg-thumb" :class="activeItem && sideFor(activeItem.id) === 'back' ? 'is-back' : ''" aria-hidden="true"></span>
                                    <button type="button" data-no-drag @click.stop="activeItem && setSide(activeItem.id, 'front')"
                                            :class="activeItem && sideFor(activeItem.id) === 'front' ? 'is-on' : ''"
                                            :aria-pressed="activeItem && sideFor(activeItem.id) === 'front' ? 'true' : 'false'">
                                        {{ __('rack.front') }}
                                    </button>
                                    <button type="button" data-no-drag @click.stop="activeItem && setSide(activeItem.id, 'back')"
                                            :class="activeItem && sideFor(activeItem.id) === 'back' ? 'is-on' : ''"
                                            :aria-pressed="activeItem && sideFor(activeItem.id) === 'back' ? 'true' : 'false'">
                                        {{ __('rack.back') }}
                                    </button>
                                </div>
                                <a class="rack-cta" data-no-drag :href="productUrl(activeItem)" @click.stop>
                                    <span x-text="labels.see"></span>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>

                <p class="rack-counter" dir="ltr" x-text="counterText">{{ sprintf('%02d / %02d', 1, count($rackItems)) }}</p>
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
                        <button type="button" class="rack-spot-close" @click="closeSpotlight()" aria-label="{{ __('rack.close') }}">
                            <span>{{ __('rack.close_short') }}</span>
                            <span aria-hidden="true">&times;</span>
                        </button>

                        <button type="button" class="rack-spot-arrow rack-spot-arrow--left"
                                @click="onArrow(-1, $event)"
                                :disabled="{{ is_rtl() ? '!canNext' : '!canPrev' }}"
                                aria-label="{{ is_rtl() ? __('rack.next') : __('rack.prev') }}">
                            <x-icon name="chevron-left" :size="22" />
                        </button>
                        <button type="button" class="rack-spot-arrow rack-spot-arrow--right"
                                @click="onArrow(1, $event)"
                                :disabled="{{ is_rtl() ? '!canPrev' : '!canNext' }}"
                                aria-label="{{ is_rtl() ? __('rack.prev') : __('rack.next') }}">
                            <x-icon name="chevron-right" :size="22" />
                        </button>

                        <div class="rack-spot-media">
                            <div class="rack-spot-hanger" aria-hidden="true">
                                <svg viewBox="0 0 300 176" focusable="false" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="rack-wood-spot" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="#f0d5ae"/>
                                            <stop offset=".28" stop-color="#d3a774"/>
                                            <stop offset=".64" stop-color="#ad7e4c"/>
                                            <stop offset="1" stop-color="#7d5730"/>
                                        </linearGradient>
                                        <linearGradient id="rack-chrome-spot" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0" stop-color="#ffffff"/>
                                            <stop offset=".3" stop-color="#b9b5ae"/>
                                            <stop offset=".55" stop-color="#f4f2ee"/>
                                            <stop offset=".8" stop-color="#807c75"/>
                                            <stop offset="1" stop-color="#4f4b46"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M150 104 V54 C150 42 150 36 150 30 C150 15 160 8 172 8 C185 8 194 17 194 30 C194 42 186 50 174 50 C168 50 163 47 160 43" fill="none" stroke="url(#rack-chrome-spot)" stroke-width="7" stroke-linecap="round"/>
                                    <path d="M150 104 C130 104 108 108 88 114 C60 122 32 134 14 146 C2 153 6 165 19 162 C50 154 88 142 122 135 C134 132 143 131 150 131 C157 131 166 132 178 135 C212 142 250 154 281 162 C294 165 298 153 286 146 C268 134 240 122 212 114 C192 108 170 104 150 104 Z" fill="url(#rack-wood-spot)"/>
                                    <path d="M147 107.5 C129 107.5 109 111.5 89 117.5 C63 125 37 136 20 147" fill="none" stroke="rgba(255,247,232,.55)" stroke-width="2.4" stroke-linecap="round"/>
                                    <path d="M22 158.5 C54 151 92 139.5 126 132.5" fill="none" stroke="rgba(60,34,12,.35)" stroke-width="2.2" stroke-linecap="round"/>
                                    <path d="M278 158.5 C246 151 208 139.5 174 132.5" fill="none" stroke="rgba(60,34,12,.28)" stroke-width="2.2" stroke-linecap="round"/>
                                    <rect x="140" y="96" width="20" height="13" rx="4" fill="url(#rack-chrome-spot)"/>
                                    <rect x="140" y="101.4" width="20" height="2" rx="1" fill="rgba(40,30,20,.4)"/>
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

                            <div class="rack-spot-controls">
                                <div class="rack-spot-swatches" x-show="activeItem && activeItem.colors.length > 1"
                                     role="group" aria-label="{{ __('rack.colours') }}">
                                    <template x-for="color in (activeItem ? activeItem.colors : [])" :key="(activeItem ? activeItem.id : '') + '-' + color.id">
                                        <button type="button" class="rack-swatch"
                                                @click="selectColor(activeItem.id, color.id)"
                                                :class="String(selectedVariantByItemId[activeItem.id]) === String(color.id) ? 'is-on' : ''"
                                                :style="'--sw: ' + (color.hex || '#ccc')"
                                                :aria-label="color.name"
                                                :aria-pressed="String(selectedVariantByItemId[activeItem.id]) === String(color.id) ? 'true' : 'false'"></button>
                                    </template>
                                </div>

                                <div class="rack-seg" x-show="hasBack(activeItem)" role="group" aria-label="{{ __('rack.side') }}">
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
