@php
    $looks = $data['looks'] ?? [];
    $lookLabels = [
        'added' => __('showcase.lookbook.added'),
        'previewAdded' => __('showcase.lookbook.preview_added'),
    ];
@endphp

@if(count($looks))
    <section class="lookbook"
             x-data="lookbookStage(@js($looks), {
                 cartUrl: @js(route('cart.add')),
                 csrf: @js(csrf_token()),
                 labels: @js($lookLabels)
             })"
             @keydown="onKeydown($event)">

        <div class="lookbook-topbar">
            <span>{{ __('showcase.lookbook.tap_pin') }}</span>
            <a href="{{ route('store.shop') }}">{{ __('showcase.lookbook.shop_collection') }} <span aria-hidden="true">{!! is_rtl() ? '&larr;' : '&rarr;' !!}</span></a>
        </div>

        <div class="lookbook-grid">
            {{-- Left Editorial Look Stage --}}
            <div class="lookbook-stage-wrap">
                <div class="lookbook-header">
                    <div class="lookbook-heading-block" x-show="!focused">
                        <h2 class="lookbook-title">{{ $section->t('title') ?: __('showcase.lookbook.heading') }}</h2>
                        <p class="lookbook-sub">{{ $section->t('subtitle') ?: __('showcase.lookbook.subtitle') }}</p>
                    </div>

                    <div class="lookbook-heading-block" x-show="focused" x-cloak>
                        <p class="lookbook-focus-eyebrow"
                           x-text="'{{ __('showcase.lookbook.look_label', ['num' => '__NUM__']) }}'.replace('__NUM__', activeLook ? activeLook.num : '01')"></p>
                        <h2 class="lookbook-focus-title" x-text="activeLook ? activeLook.name : ''"></h2>
                    </div>

                    <button type="button"
                            class="lookbook-close-focus"
                            x-show="focused"
                            x-cloak
                            data-no-drag
                            @click.stop="toggleFocus(false)"
                            aria-label="{{ __('showcase.lookbook.close_focus') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="lookbook-stage"
                     x-ref="stage"
                     :class="focused ? 'is-focused' : ''"
                     tabindex="0"
                     role="region"
                     aria-label="{{ __('showcase.lookbook.heading') }}"
                     @pointerdown="onPointerDown($event)"
                     @pointermove="onPointerMove($event)"
                     @pointerup="onPointerUp($event)"
                     @pointercancel="onPointerUp($event)"
                     @wheel="onWheel($event)">

                    <div class="lookbook-floor" aria-hidden="true"></div>

                    @foreach($looks as $index => $look)
                        <div class="lookbook-item" data-look-index="{{ $index }}">
                            <button type="button"
                                    class="lookbook-model-btn"
                                    @click="onLookClick({{ $index }})"
                                    aria-label="{{ $look['name'] }}">
                                <img class="lookbook-model-img"
                                     src="{{ $look['image'] }}"
                                     alt="{{ $look['name'] }}"
                                     loading="eager"
                                     decoding="async"
                                     draggable="false">
                            </button>

                            {{-- Numbered garment hotspot pins (active in Focus mode) --}}
                            <div class="lookbook-pins"
                                 x-show="focused && activeIndex === {{ $index }}"
                                 x-cloak>
                                @foreach($look['pieces'] as $piece)
                                    <button type="button"
                                            class="lookbook-pin"
                                            data-no-drag
                                            style="left: {{ $piece['pin']['x'] }}%; top: {{ $piece['pin']['y'] }}%;"
                                            :class="hoveredPin === {{ $piece['index'] }} ? 'is-hot' : ''"
                                            @pointerenter="hoveredPin = {{ $piece['index'] }}"
                                            @pointerleave="hoveredPin = null"
                                            @click.stop="hoveredPin = hoveredPin === {{ $piece['index'] }} ? null : {{ $piece['index'] }}"
                                            aria-label="{{ $piece['title'] }}">
                                        {{ $piece['index'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <button type="button"
                            class="lookbook-arrow lookbook-arrow--left"
                            x-show="!focused"
                            data-no-drag
                            @click.stop="onArrow(-1, $event)"
                            aria-label="{{ is_rtl() ? __('showcase.lookbook.next_look') : __('showcase.lookbook.prev_look') }}">
                        <x-icon name="chevron-left" :size="18" />
                    </button>
                    <button type="button"
                            class="lookbook-arrow lookbook-arrow--right"
                            x-show="!focused"
                            data-no-drag
                            @click.stop="onArrow(1, $event)"
                            aria-label="{{ is_rtl() ? __('showcase.lookbook.prev_look') : __('showcase.lookbook.next_look') }}">
                        <x-icon name="chevron-right" :size="18" />
                    </button>
                </div>

                <div class="lookbook-dots" x-show="!focused" role="tablist" aria-label="{{ __('showcase.lookbook.heading') }}">
                    @foreach($looks as $index => $look)
                        <button type="button"
                                class="lookbook-dot"
                                :class="activeIndex === {{ $index }} ? 'is-on' : ''"
                                @click="goToIndex({{ $index }})"
                                aria-label="{{ $look['name'] }}"></button>
                    @endforeach
                </div>
            </div>

            {{-- Right Sidebar: "In this look" pieces + Bundle CTA --}}
            <aside class="lookbook-sidebar">
                <div class="lookbook-sidebar-head">
                    <h3 class="lookbook-sidebar-title">{{ __('showcase.lookbook.in_this_look') }}</h3>
                    <span class="lookbook-sidebar-count"
                          x-text="'{{ __('showcase.lookbook.pieces_count', ['count' => '__N__']) }}'.replace('__N__', activeLook ? activeLook.pieces.length : 0)"></span>
                </div>

                <div class="lookbook-pieces">
                    <template x-for="piece in (activeLook ? activeLook.pieces : [])"
                              :key="(activeLook ? activeLook.id : '') + '-' + piece.product_id">
                        <div class="lookbook-piece"
                             :class="hoveredPin === piece.index ? 'is-hot' : ''"
                             @pointerenter="hoveredPin = piece.index"
                             @pointerleave="hoveredPin = null">
                            <a class="lookbook-piece-thumb" :href="piece.url">
                                <img :src="piece.image" :alt="piece.title" loading="lazy" decoding="async">
                                <span class="lookbook-piece-new" x-show="piece.is_new">{{ __('showcase.lookbook.new_badge') }}</span>
                                <span class="lookbook-piece-num" x-text="piece.index"></span>
                            </a>

                            <div class="lookbook-piece-info">
                                <p class="lookbook-piece-eyebrow" x-text="piece.eyebrow"></p>
                                <a class="lookbook-piece-name" :href="piece.url" x-text="piece.title"></a>
                                <p class="lookbook-piece-price" x-text="piece.price"></p>
                            </div>

                            <button type="button"
                                    class="lookbook-piece-add"
                                    :class="addedPieceIds[piece.product_id] ? 'is-added' : ''"
                                    @click.stop="addPiece(piece)"
                                    :aria-label="'{{ __('showcase.lookbook.add_piece', ['name' => '__NAME__']) }}'.replace('__NAME__', piece.title)">
                                <span x-show="!addedPieceIds[piece.product_id] && addingPieceId !== piece.product_id">+</span>
                                <span x-show="addingPieceId === piece.product_id" x-cloak>&hellip;</span>
                                <span x-show="addedPieceIds[piece.product_id]" x-cloak>&#10003;</span>
                            </button>
                        </div>
                    </template>
                </div>

                <div class="lookbook-bundle" x-show="activeLook">
                    <div class="lookbook-bundle-row">
                        <div>
                            <p class="lookbook-bundle-title">{{ __('showcase.lookbook.complete_title') }}</p>
                            <p class="lookbook-bundle-sub"
                               x-text="'{{ __('showcase.lookbook.complete_sub', ['count' => '__N__']) }}'.replace('__N__', activeLook ? activeLook.pieces.length : 3)"></p>
                        </div>
                        <div class="lookbook-bundle-prices">
                            <span class="lookbook-bundle-old" x-text="activeLook ? activeLook.original_total : ''"></span>
                            <span class="lookbook-bundle-new" x-text="activeLook ? activeLook.bundle_total : ''"></span>
                        </div>
                    </div>

                    <button type="button"
                            class="lookbook-bundle-cta"
                            :disabled="bundleState === 'loading'"
                            @click="addBundle()">
                        <span x-show="bundleState === 'idle'">{{ __('showcase.lookbook.add_bundle') }}</span>
                        <span x-show="bundleState === 'loading'" x-cloak>{{ __('showcase.lookbook.adding') }}</span>
                        <span x-show="bundleState === 'done'" x-cloak>&#10003; {{ __('showcase.lookbook.added') }}</span>
                    </button>
                </div>
            </aside>
        </div>

        <div class="lookbook-toast" x-show="toast" x-cloak x-transition x-text="toast" role="status" aria-live="polite"></div>
    </section>
@endif
