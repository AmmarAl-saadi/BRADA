@php($banners = $data['banners'] ?? collect())

@if($banners->isNotEmpty())
    <section class="relative" x-data="{ active: 0, count: {{ $banners->count() }} }"
             @if($banners->count() > 1) x-init="setInterval(() => active = (active + 1) % count, 7000)" @endif>
        <div class="relative h-[72vh] min-h-[460px] w-full overflow-hidden bg-canvas md:h-[82vh]">
            @foreach($banners as $index => $banner)
                <div x-show="active === {{ $index }}" x-transition.opacity.duration.900ms class="absolute inset-0">
                    <img src="{{ media_url($banner->image_desktop) }}" alt="{{ $banner->title }}"
                         class="h-full w-full object-cover" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#160e08]/90 via-[#160e08]/35 to-[#160e08]/15"></div>
                    <div class="absolute inset-x-0 bottom-0">
                        <div class="container-page pb-16 md:pb-24">
                            <div class="max-w-2xl text-[#f6ead3]" dir="auto">
                                <p class="flex items-center gap-3 text-[0.62rem] font-medium uppercase tracking-[0.4em] text-accent">
                                    <span class="h-px w-10 bg-accent"></span>
                                    {{ $section->subtitle ?: setting('site.tagline') }}
                                </p>
                                <h1 class="mt-5 font-heading text-[2.7rem] font-light leading-[1.02] tracking-tight md:text-[4.5rem]">{{ $banner->title }}</h1>
                                @if($banner->subtitle)
                                    <p class="mt-5 max-w-md text-sm leading-relaxed text-[#e6d8c0]/85 md:text-[0.95rem]">{{ $banner->subtitle }}</p>
                                @endif
                                @if($banner->link)
                                    <a href="{{ $banner->link }}" class="btn mt-9 border border-accent px-9 py-3.5 text-accent transition hover:bg-accent hover:text-accent-fg">
                                        {{ $banner->button_text ?: __('shop.view_all') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($banners->count() > 1)
                <div class="absolute inset-x-0 bottom-6 flex justify-center gap-3">
                    @foreach($banners as $index => $banner)
                        <button type="button" @click="active = {{ $index }}"
                                :class="active === {{ $index }} ? 'w-10 bg-accent' : 'w-3 bg-white/40'"
                                class="h-px transition-all duration-500" aria-label="{{ __('shop.view_all') }} {{ $index + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
