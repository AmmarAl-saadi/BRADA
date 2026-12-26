@php
    $shoes = $data['shoes'] ?? [];
    $wheelLabels = [
        'added' => __('showcase.wheel.added'),
        'previewAdded' => __('showcase.wheel.preview_added'),
    ];
    $totalPad = str_pad((string) count($shoes), 2, '0', STR_PAD_LEFT);
@endphp

@if(count($shoes))
    <section class="wheel-section"
             x-data="footwearWheel(@js($shoes), {
                 cartUrl: @js(route('cart.add')),
                 csrf: @js(csrf_token()),
                 labels: @js($wheelLabels)
             })"
             @keydown="onKeydown($event)">

        <div class="wheel-stage"
             x-ref="stage"
             tabindex="0"
             role="region"
             aria-roledescription="carousel"
             aria-label="{{ __('showcase.wheel.region') }}"
             @pointerdown="onStageDown($event)"
             @pointermove="onStageMove($event)"
             @pointerup="onStageUp($event)"
             @pointercancel="onStageUp($event)"
             @wheel="onWheelScroll($event)">

            {{-- Top-left Active Shoe Readout --}}
            <div class="wheel-readout" data-no-drag aria-live="polite">
                <p class="wheel-counter" dir="ltr" x-text="counterText">01 / {{ $totalPad }}</p>
                <h2 class="wheel-title" x-text="activeShoe ? activeShoe.title : ''">{{ $shoes[0]['title'] }}</h2>
                <p class="wheel-price" x-text="activeShoe ? activeShoe.price : ''">{{ $shoes[0]['price'] }}</p>
                <button type="button" class="wheel-details-btn" @click.stop="openModal()">
                    <span>{{ __('showcase.wheel.view_details') }}</span>
                    <span aria-hidden="true">{!! is_rtl() ? '&larr;' : '&rarr;' !!}</span>
                </button>
            </div>

            {{-- Sweeping Diagonal 3D Orbital Arc --}}
            <div class="wheel-track">
                @foreach($shoes as $index => $shoe)
                    <div class="wheel-item" data-wheel-index="{{ $index }}">
                        <button type="button"
                                class="wheel-shoe-btn"
                                @click="onShoeClick({{ $index }})"
                                aria-label="{{ $shoe['title'] }}">
                            <img class="wheel-shoe-img"
                                 src="{{ $shoe['image'] }}"
                                 alt="{{ $shoe['title'] }}"
                                 loading="eager"
                                 decoding="async"
                                 draggable="false">
                        </button>
                    </div>
                @endforeach
            </div>

            {{-- Bottom-center Tactile Metallic Knurled Thumbwheel --}}
            <div class="wheel-scrub-wrap" data-no-drag>
                <span class="wheel-scrub-dot" aria-hidden="true"></span>
                <div class="wheel-scrub-row" dir="ltr">
                    <span class="wheel-scrub-end">01</span>
                    <div class="wheel-scrubber"
                         x-ref="scrubber"
                         role="slider"
                         aria-label="{{ __('showcase.wheel.drag_wheel') }}"
                         :aria-valuemin="1"
                         :aria-valuemax="shoes.length"
                         :aria-valuenow="activeIndex + 1"
                         @pointerdown="onScrubDown($event)"
                         @pointermove="onScrubMove($event)"
                         @pointerup="onScrubUp($event)"
                         @pointercancel="onScrubUp($event)">
                        <div class="wheel-scrubber-ticks" x-ref="scrubberTicks" aria-hidden="true"></div>
                    </div>
                    <span class="wheel-scrub-end">{{ $totalPad }}</span>
                </div>
                <span class="wheel-scrub-label">{{ __('showcase.wheel.drag_wheel') }}</span>
            </div>

            {{-- Bottom-right Quick EU Size Grid (desktop) --}}
            <div class="wheel-quick-sizes" data-no-drag role="group" aria-label="{{ __('showcase.wheel.shoe_size') }}">
                <template x-for="size in (activeShoe ? activeShoe.sizes : [])"
                          :key="(activeShoe ? activeShoe.id : '') + '-q-' + size.id">
                    <button type="button"
                            class="wheel-size-btn"
                            :disabled="!size.in_stock"
                            :class="selectedSize && String(selectedSize.id) === String(size.id) ? 'is-on' : ''"
                            @click.stop="pickSize(size, true)"
                            x-text="size.label"></button>
                </template>
            </div>
        </div>

        {{-- Full-Screen Split Quick-View Modal (Video 2) --}}
        <template x-teleport="body">
            <div class="wheel-modal"
                 x-show="modalOpen"
                 x-cloak
                 role="dialog"
                 aria-modal="true"
                 :aria-label="activeShoe ? activeShoe.title : ''"
                 @keydown.escape.window="closeModal()"
                 x-transition:enter="wheel-modal-t"
                 x-transition:enter-start="wheel-modal-t--off"
                 x-transition:enter-end="wheel-modal-t--on"
                 x-transition:leave="wheel-modal-t"
                 x-transition:leave-start="wheel-modal-t--on"
                 x-transition:leave-end="wheel-modal-t--off">

                <button type="button"
                        class="wheel-modal-close"
                        @click="closeModal()"
                        aria-label="{{ __('showcase.wheel.close') }}">
                    <span>{{ __('showcase.wheel.close_short') }}</span>
                    <span aria-hidden="true">&times;</span>
                </button>

                <div class="wheel-modal-grid">
                    {{-- Left: Floating Shoe + Thumbnails + Stepper --}}
                    <div class="wheel-modal-left">
                        <div class="wheel-modal-hero">
                            <img :src="activeShoe ? activeShoe.image : ''"
                                 :alt="activeShoe ? activeShoe.title : ''"
                                 :class="modalBlur ? 'is-blurred' : ''"
                                 draggable="false">
                        </div>

                        <div class="wheel-modal-foot">
                            <div class="wheel-thumbs" role="group" aria-label="{{ __('showcase.wheel.region') }}">
                                <template x-for="(shoe, idx) in shoes" :key="'th-' + shoe.id">
                                    <button type="button"
                                            class="wheel-thumb"
                                            :class="idx === activeIndex ? 'is-on' : ''"
                                            @click="goToIndex(idx)"
                                            :aria-label="shoe.title">
                                        <img :src="shoe.image" :alt="shoe.title" loading="lazy" decoding="async">
                                    </button>
                                </template>
                            </div>

                            <div class="wheel-modal-stepper" dir="ltr">
                                <button type="button"
                                        class="wheel-step-btn"
                                        @click="step(-1)"
                                        aria-label="{{ __('showcase.wheel.prev') }}">
                                    <x-icon name="chevron-left" :size="16" />
                                </button>
                                <span class="wheel-counter" x-text="counterText"></span>
                                <button type="button"
                                        class="wheel-step-btn"
                                        @click="step(1)"
                                        aria-label="{{ __('showcase.wheel.next') }}">
                                    <x-icon name="chevron-right" :size="16" />
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Product Title, Price, EU Size Grid, Add to Bag CTA --}}
                    <div class="wheel-modal-right">
                        <h3 class="wheel-modal-title"
                            :class="modalBlur ? 'is-blurred' : ''"
                            x-text="activeShoe ? activeShoe.title : ''"></h3>
                        <p class="wheel-modal-price" x-text="activeShoe ? activeShoe.price : ''"></p>

                        <div class="wheel-modal-size-head">
                            <span class="wheel-modal-size-label">{{ __('showcase.wheel.shoe_size') }}</span>
                            <span class="wheel-modal-size-val" x-text="selectedSize ? selectedSize.label : ''"></span>
                        </div>

                        <div class="wheel-modal-sizes" role="group" aria-label="{{ __('showcase.wheel.shoe_size') }}">
                            <template x-for="size in (activeShoe ? activeShoe.sizes : [])"
                                      :key="(activeShoe ? activeShoe.id : '') + '-m-' + size.id">
                                <button type="button"
                                        class="wheel-size-btn"
                                        :disabled="!size.in_stock"
                                        :class="selectedSize && String(selectedSize.id) === String(size.id) ? 'is-on' : ''"
                                        @click="pickSize(size, false)"
                                        x-text="size.label"></button>
                            </template>
                        </div>

                        <button type="button"
                                class="wheel-modal-cta"
                                :disabled="!selectedSize || bagState === 'loading'"
                                @click="addToBag()">
                            <span x-show="!selectedSize">{{ __('showcase.wheel.select_size') }}</span>
                            <span x-show="selectedSize && bagState === 'idle'" x-cloak>{{ __('showcase.wheel.add_to_bag') }}</span>
                            <span class="wheel-spinner" x-show="bagState === 'loading'" x-cloak aria-hidden="true"></span>
                            <span x-show="bagState === 'done'" x-cloak>&#10003; {{ __('showcase.wheel.added') }}</span>
                        </button>

                        <a class="wheel-modal-link"
                           :href="activeShoe ? activeShoe.url : '#'"
                           @click="closeModal()">
                            <span>{{ __('showcase.wheel.view_full_details') }}</span>
                            <span aria-hidden="true">{!! is_rtl() ? '&larr;' : '&rarr;' !!}</span>
                        </a>
                    </div>
                </div>
            </div>
        </template>

        <div class="lookbook-toast" x-show="toast" x-cloak x-transition x-text="toast" role="status" aria-live="polite"></div>
    </section>
@endif
