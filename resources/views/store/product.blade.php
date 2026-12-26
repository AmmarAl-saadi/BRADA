@extends('layouts.store')

@section('content')
    <div class="bg-marble border-b border-line">
        <div class="container-page py-6">
            <nav class="flex flex-wrap items-center gap-2 text-[0.72rem] uppercase tracking-[0.14em] text-muted" aria-label="breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-accent">{{ __('shop.home') }}</a>
                <span class="text-accent">/</span>
                @if($product->category)
                    <a href="{{ $product->category->url }}" class="transition hover:text-accent">{{ $product->category->t('name') }}</a>
                    <span class="text-accent">/</span>
                @endif
                <span class="text-ink">{{ $product->t('name') }}</span>
            </nav>
        </div>
    </div>

    <div class="container-page pb-16" x-data="productOptions(@js($variantPayload), { basePrice: {{ (float) $product->base_price }}, colour: {{ $initialColor ?? 'null' }}, colorNames: @js($colorNames ?? []) })">
        <div class="grid gap-10 lg:grid-cols-2 lg:gap-14">
            {{-- Gallery --}}
            <div class="space-y-3" x-data="{ active: 0 }">
                <div class="relative aspect-editorial overflow-hidden border border-line bg-canvas">
                    @forelse($product->images as $index => $image)
                        @php($cutout = is_cutout_image($image->path))
                        <img x-show="!image && active === {{ $index }}"
                             x-transition.opacity.duration.200ms
                             src="{{ media_url($image->path) }}" alt="{{ $image->alt ?: $product->t('name') }}"
                             class="absolute inset-0 h-full w-full {{ $cutout ? 'object-contain p-6 drop-shadow-[0_18px_24px_rgba(33,23,16,0.14)]' : 'object-cover' }}" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                    @empty
                        <div class="flex h-full items-center justify-center text-sm uppercase tracking-widest text-muted">
                            {{ $product->t('name') }}
                        </div>
                    @endforelse
                    <template x-if="image">
                        <img :src="image" :alt="@js($product->t('name'))"
                             class="absolute inset-0 h-full w-full {{ is_cutout_image($product->main_image) ? 'object-contain p-6 drop-shadow-[0_18px_24px_rgba(33,23,16,0.14)]' : 'object-cover' }}">
                    </template>

                    @if($product->is_sold_out)
                        <span class="pill absolute start-4 top-4 bg-ink text-white">{{ __('shop.sold_out') }}</span>
                    @elseif($product->is_new)
                        <span class="pill absolute start-4 top-4 bg-surface text-ink">{{ __('shop.new') }}</span>
                    @endif
                </div>

                @if($product->images->count() > 1)
                    <div class="grid grid-cols-5 gap-2">
                        @foreach($product->images as $index => $image)
                            @php($thumbUrl = media_url($image->path))
                            @php($thumbCutout = is_cutout_image($image->path))
                            @php($thumbLabel = $product->t('name') . ' — ' . ($index + 1))
                            <button type="button" @click="active = {{ $index }}; manualImage = @js($thumbUrl)"
                                    :class="(image ? image === @js($thumbUrl) : active === {{ $index }}) ? 'border-primary' : 'border-transparent'"
                                    class="aspect-square overflow-hidden rounded border-2 bg-canvas"
                                    aria-label="{{ $thumbLabel }}">
                                <img src="{{ $thumbUrl }}" alt="{{ $thumbLabel }}" loading="lazy"
                                     class="h-full w-full {{ $thumbCutout ? 'object-contain p-1.5' : 'object-cover' }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Details --}}
            <div class="lg:sticky lg:top-28 lg:self-start">
                @if($product->brand)
                    <p class="eyebrow">{{ $product->brand->name }}</p>
                @endif
                <h1 class="mt-2 font-heading text-3xl leading-tight md:text-4xl">{{ $product->t('name') }}</h1>

                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <p class="text-lg font-medium" x-show="!variant">{{ money($product->base_price) }}</p>
                    <span class="text-lg font-medium" x-cloak x-show="variant" x-text="'{{ setting('currency.symbol') }} ' + Number(price).toFixed({{ (int) setting('currency.decimals', 3) }})"></span>
                    @if($product->is_on_sale)
                        <span class="text-sm text-muted line-through">{{ money($product->compare_at_price) }}</span>
                        <span class="pill bg-accent text-accent-fg">-{{ $product->discount_percent }}%</span>
                    @endif
                </div>

                @if($product->approvedReviews->isNotEmpty())
                    <a href="#reviews" class="mt-3 inline-flex items-center gap-2 text-sm text-muted">
                        <span class="flex gap-0.5 text-accent">
                            @for($i = 1; $i <= 5; $i++)
                                <x-icon name="star" :size="13" class="{{ $i <= round($product->rating) ? 'fill-current' : 'opacity-25' }}" />
                            @endfor
                        </span>
                        {{ trans_choice('product.reviews_count', $product->approvedReviews->count(), ['count' => $product->approvedReviews->count()]) }}
                    </a>
                @endif

                @if($product->t('short_description'))
                    <p class="mt-4 text-[0.95rem] leading-relaxed text-muted" dir="auto">{{ $product->t('short_description') }}</p>
                @endif

                <form method="POST" action="{{ route('cart.add') }}" class="mt-7 space-y-6">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="variant_id" :value="variant ? variant.id : ''">

                    @if($colors->isNotEmpty())
                        <div>
                            <div class="flex items-center justify-between">
                                <p class="eyebrow">
                                    {{ __('product.select_colour') }}
                                    <span class="ms-2 font-normal normal-case tracking-normal text-ink" x-show="colourName" x-text="'— ' + colourName"></span>
                                </p>
                                <span class="text-xs text-muted" x-text="variant && variant.sku ? variant.sku : ''"></span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($colors as $color)
                                    <button type="button" @click="selectColour({{ $color->id }})"
                                            :class="String(colour) === '{{ $color->id }}' ? 'ring-2 ring-primary ring-offset-2' : ''"
                                            class="h-9 w-9 rounded-full border border-line"
                                            style="background-color: {{ $color->hex }}"
                                            title="{{ $color->displayName() }}" aria-label="{{ $color->displayName() }}"></button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($sizes->isNotEmpty())
                        <div>
                            <div class="flex items-center justify-between">
                                <p class="eyebrow">{{ __('product.size') }}</p>
                                @if($product->sizeGuide)
                                    <a href="{{ $product->sizeGuide->url }}" class="text-xs underline decoration-line underline-offset-4 hover:decoration-primary">{{ __('product.size_guide') }}</a>
                                @endif
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($sizes as $size)
                                    <button type="button" @click="size = {{ $size->id }}"
                                            :class="String(size) === '{{ $size->id }}' ? 'border-primary bg-primary text-primary-fg' : 'border-line'"
                                            :disabled="!colour || sizeStock({{ $size->id }}) < 1"
                                            class="min-w-11 border px-3 py-2 text-sm transition disabled:cursor-not-allowed disabled:opacity-35">
                                        {{ $size->name }}
                                    </button>
                                @endforeach
                            </div>
                            <p class="mt-2 text-xs" x-show="variant" x-cloak>
                                <span x-show="available" class="text-emerald-700">{{ __('product.in_stock') }}</span>
                                <span x-show="!available" class="text-red-700">{{ __('product.out_of_stock') }}</span>
                            </p>
                        </div>
                    @endif

                    <div class="flex items-center gap-4">
                        <div class="flex items-center border border-line">
                            <button type="button" class="px-3 py-2.5 text-muted hover:text-ink" @click="quantity = Math.max(1, quantity - 1)" aria-label="{{ __('cart.decrease_quantity') }}">
                                <x-icon name="minus" :size="14" />
                            </button>
                            <input type="number" name="quantity" x-model.number="quantity" min="1" max="20"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-sm focus:ring-0" aria-label="{{ __('product.quantity') }}">
                            <button type="button" class="px-3 py-2.5 text-muted hover:text-ink" @click="quantity = Math.min(20, quantity + 1)" aria-label="{{ __('cart.increase_quantity') }}">
                                <x-icon name="plus" :size="14" />
                            </button>
                        </div>

                        <button type="submit" class="btn-primary flex-1 disabled:opacity-40"
                                :disabled="{{ $product->is_sold_out ? 'true' : '!variant || !available' }}">
                            <span x-show="!variant">{{ $product->is_sold_out ? __('product.sold_out') : __('product.select_size') }}</span>
                            <span x-show="variant" x-cloak>{{ __('product.add_to_bag') }}</span>
                        </button>
                    </div>

                    @if($product->is_sold_out)
                        <div class="rounded-brand border border-line bg-canvas p-4" x-data="{ open: false }">
                            <button type="button" @click="open = !open" class="text-sm underline decoration-line underline-offset-4">
                                {{ __('product.notify_me') }}
                            </button>
                            <form method="POST" action="{{ route('store.restock.notify', $product) }}" x-show="open" x-cloak class="mt-3 flex flex-col gap-2 sm:flex-row">
                                @csrf
                                <input type="hidden" name="variant_id" :value="variant ? variant.id : {{ $product->variants->first()?->id ?? 0 }}">
                                <input type="email" name="email" required placeholder="{{ __('shop.email_placeholder') }}" class="field-input flex-1">
                                <button type="submit" class="btn-outline btn-sm">{{ __('product.notify_me') }}</button>
                            </form>
                        </div>
                    @endif
                </form>

                @auth
                    <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="flex items-center gap-2 text-sm text-muted hover:text-ink">
                            <x-icon name="heart" :size="16" /> {{ __('product.wishlist') }}
                        </button>
                    </form>
                @endauth

                <dl class="mt-8 space-y-2.5 border-t border-accent pt-6 text-[0.82rem] text-muted">
                    <div class="flex gap-2"><x-icon name="truck" :size="15" /><span>{{ __('pages.trust_shipping') }} · <bdi>{{ setting_localized('shipping.delivery_time') }}</bdi></span></div>
                    <div class="flex gap-2"><x-icon name="refresh" :size="15" /><span>{{ __('pages.trust_returns') }}</span></div>
                    <div class="flex gap-2"><x-icon name="shield" :size="15" /><span>{{ __('pages.trust_secure') }}</span></div>
                </dl>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="mt-16 border-t border-line pt-10" x-data="{ tab: 'description' }">
            <div class="flex flex-wrap gap-6 border-b border-line">
                @foreach([['description', __('product.description')], ['material', __('product.material')], ['shipping', __('product.shipping')], ['reviews', __('product.reviews')]] as [$key, $label])
                    <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'border-primary text-ink' : 'border-transparent text-muted'"
                            class="-mb-px border-b-2 pb-3 text-sm font-medium uppercase tracking-wider">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="py-8">
                <div x-show="tab === 'description'" class="prose-editorial max-w-prose" dir="auto">
                    {!! $product->t('description') ?: '<p>'.e($product->short_description).'</p>' !!}
                </div>
                <div x-show="tab === 'material'" x-cloak class="prose-editorial max-w-prose">
                    {!! $product->t('material_care') ? nl2br(e($product->t('material_care'))) : '<p>'.e(__('product.material')).'</p>' !!}
                </div>
                <div x-show="tab === 'shipping'" x-cloak class="prose-editorial max-w-prose">
                    {!! $product->t('shipping_returns') ? nl2br(e($product->t('shipping_returns'))) : '<p>'.e(__('pages.trust_returns')).'</p>' !!}
                </div>
                <div x-show="tab === 'reviews'" x-cloak id="reviews" class="max-w-3xl scroll-mt-28">
                    @if($product->approvedReviews->isEmpty())
                        <p class="text-sm text-muted">{{ __('product.no_reviews') }}</p>
                    @else
                        <div class="space-y-6">
                            @foreach($product->approvedReviews as $review)
                                <article class="border-b border-line pb-6">
                                    <div class="flex items-center gap-2">
                                        <span class="flex gap-0.5 text-accent">
                                            @for($i = 1; $i <= 5; $i++)
                                                <x-icon name="star" :size="13" class="{{ $i <= $review->rating ? 'fill-current' : 'opacity-25' }}" />
                                            @endfor
                                        </span>
                                        <span class="text-sm font-medium">{{ $review->author_name }}</span>
                                        <span class="text-xs text-muted">{{ $review->created_at->format('M Y') }}</span>
                                    </div>
                                    @if($review->t('title'))<p class="mt-2 font-medium">{{ $review->t('title') }}</p>@endif
                                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ $review->t('body') }}</p>
                                    @if($review->reply)
                                        <p class="mt-3 border-s-2 border-line ps-3 text-sm text-muted"><strong>{{ setting('site.name') }}:</strong> {{ $review->reply }}</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif

                    <details class="mt-8 border border-line p-5">
                        <summary class="cursor-pointer text-sm font-medium">{{ __('product.write_review') }}</summary>
                        <form method="POST" action="{{ route('store.review.store', $product) }}" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <label class="field-label">{{ __('product.your_rating') }}</label>
                                <div class="flex gap-1 text-accent" x-data="{ rating: 5 }">
                                    @for($i = 1; $i <= 5; $i++)
                                        <button type="button" @click="rating = {{ $i }}" :class="rating >= {{ $i }} ? '' : 'opacity-30'">
                                            <x-icon name="star" :size="22" />
                                        </button>
                                    @endfor
                                    <input type="hidden" name="rating" :value="rating">
                                </div>
                            </div>
                            @guest
                                <div>
                                    <label class="field-label" for="author_name">{{ __('product.your_name') }}</label>
                                    <input id="author_name" name="author_name" required class="field-input" value="{{ old('author_name') }}">
                                </div>
                            @endguest
                            <div>
                                <label class="field-label" for="review_title">{{ __('product.review_title') }}</label>
                                <input id="review_title" name="title" class="field-input" value="{{ old('title') }}">
                            </div>
                            <div>
                                <label class="field-label" for="review_body">{{ __('product.review_body') }}</label>
                                <textarea id="review_body" name="body" rows="4" required class="field-input">{{ old('body') }}</textarea>
                            </div>
                            <button type="submit" class="btn-primary btn-sm">{{ __('product.submit_review') }}</button>
                        </form>
                    </details>
                </div>
            </div>
        </div>

        @if($related->isNotEmpty())
            <section class="mt-8">
                <h2 class="font-heading text-2xl md:text-3xl">{{ __('product.related') }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4">
                    @foreach($related as $item)
                        <x-store.product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Sticky mobile add to cart --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface p-3 backdrop-blur lg:hidden"
         x-data="{ show: false }" x-show="show" x-cloak
         x-init="window.addEventListener('scroll', () => show = window.scrollY > 500)">
        <div class="flex items-center gap-3">
            <div class="flex-1">
                <p class="truncate text-sm font-medium">{{ $product->t('name') }}</p>
                <p class="text-xs text-muted">{{ money($product->base_price) }}</p>
            </div>
            <button type="button" class="btn-primary btn-sm"
                    @click="document.querySelector('form[action=\'{{ route('cart.add') }}\']').submit()">
                {{ __('product.add_to_bag') }}
            </button>
        </div>
    </div>
@endsection
