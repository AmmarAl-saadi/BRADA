@php($banners = $data['banners'] ?? collect())
@php($categories = $data['categories'] ?? collect())

@if($banners->isNotEmpty())
    <section class="relative overflow-hidden border-b border-line bg-marble"
             x-data="{ active: 0, count: {{ $banners->count() }} }"
             @if($banners->count() > 1) x-init="setInterval(() => active = (active + 1) % count, 8000)" @endif>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-accent to-transparent"></div>

        <div class="container-page pt-7 md:pt-12">
            <div class="mx-auto w-full max-w-5xl">
                <div class="border border-[#cbb287] bg-surface p-1.5 shadow-[0_36px_70px_-45px_rgba(36,26,18,0.55)] md:p-2">
                    <div class="relative aspect-[470/353] overflow-hidden border border-[#e2d3b6] md:aspect-[960/353]">
                        @foreach($banners as $index => $banner)
                            @php($image = $banner->image_desktop)
                            @if($banner->link)
                                <a href="{{ $banner->link }}" x-show="active === {{ $index }}"
                                   @if($index > 0) x-transition.opacity.duration.700ms @endif
                                   class="absolute inset-0 block">
                            @else
                                <div x-show="active === {{ $index }}"
                                     @if($index > 0) x-transition.opacity.duration.700ms @endif
                                     class="absolute inset-0">
                            @endif
                                <picture>
                                    <source media="(max-width: 767px)" srcset="{{ media_url($banner->image_mobile ?: $image) }}">
                                    <img src="{{ media_url($image) }}" alt="{{ $banner->t('title') }}"
                                         class="h-full w-full object-cover" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                                </picture>
                            @if($banner->link)
                                </a>
                            @else
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="container-page pb-11 pt-8 text-center md:pb-16 md:pt-12">
            <div class="grid">
                @foreach($banners as $index => $banner)
                    <div class="col-start-1 row-start-1" x-show="active === {{ $index }}">
                        <p class="flex items-center justify-center gap-3 text-[0.72rem] font-medium uppercase tracking-[0.28em] text-accent">
                            <span class="hidden h-px w-10 bg-accent sm:block"></span>
                            {{ $section->t('subtitle') ?: setting_localized('site.tagline') }}
                            <span class="hidden h-px w-10 bg-accent sm:block"></span>
                        </p>
                        <h1 class="mx-auto mt-4 max-w-3xl font-heading text-[2.35rem] font-light leading-[1.04] tracking-tight md:text-[3.9rem]">
                            {{ $banner->t('title') }}
                        </h1>
                        @if($banner->t('subtitle'))
                            <p class="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-muted md:text-[0.95rem]">{{ $banner->t('subtitle') }}</p>
                        @endif
                        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                            @if($banner->link)
                                <a href="{{ $banner->link }}" class="btn-primary w-full px-10 sm:w-auto">
                                    {{ $banner->t('button_text') ?: __('shop.view_all') }}
                                </a>
                            @endif
                            <a href="{{ route('store.shop') }}" class="btn-ghost group gap-3 px-6 text-[0.78rem] uppercase tracking-[0.16em]">
                                {{ __('shop.all_products') }}
                                <span class="h-px w-8 bg-accent transition-all duration-300 group-hover:w-12"></span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($banners->count() > 1)
                <div class="mt-9 flex justify-center gap-3">
                    @foreach($banners as $index => $banner)
                        <button type="button" @click="active = {{ $index }}"
                                :class="active === {{ $index }} ? 'w-10 bg-accent' : 'w-3 bg-[#d8c9ae]'"
                                class="h-px transition-all duration-500"
                                aria-label="{{ __('shop.view_all') }} {{ $index + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Desktop already shows these categories in the header; keep the quick scroller for mobile only. --}}
    @if($categories->isNotEmpty())
        <div class="border-b border-line bg-surface lg:hidden">
            <div class="container-page flex items-center gap-2 overflow-x-auto py-3.5 no-scrollbar">
                <span class="whitespace-nowrap pe-1 text-[0.68rem] uppercase tracking-[0.18em] text-muted">{{ __('shop.shop') }}</span>
                <span class="me-1 h-px w-5 shrink-0 bg-accent"></span>
                @foreach($categories as $category)
                    <a href="{{ $category->url }}" class="chip whitespace-nowrap">{{ $category->t('name') }}</a>
                @endforeach
            </div>
        </div>
    @endif
@endif
