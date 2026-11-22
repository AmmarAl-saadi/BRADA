@php($banners = $data['banners'] ?? collect())

@if($banners->isNotEmpty())
    <section class="relative" x-data="{ active: 0, count: {{ $banners->count() }} }"
             @if($banners->count() > 1) x-init="setInterval(() => active = (active + 1) % count, 6000)" @endif>
        <div class="relative h-[68vh] min-h-[440px] w-full overflow-hidden bg-canvas md:h-[78vh]">
            @foreach($banners as $index => $banner)
                <div x-show="active === {{ $index }}" x-transition.opacity.duration.700ms class="absolute inset-0">
                    <img src="{{ media_url($banner->image_desktop) }}" alt="{{ $banner->title }}"
                         class="h-full w-full object-cover" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0">
                        <div class="container-page pb-14 md:pb-20">
                            <div class="max-w-xl text-white" dir="auto">
                                <p class="eyebrow text-white/70">{{ $section->subtitle ?: setting('site.tagline') }}</p>
                                <h1 class="mt-3 font-heading text-4xl leading-[1.05] md:text-6xl">{{ $banner->title }}</h1>
                                @if($banner->subtitle)
                                    <p class="mt-4 max-w-md text-sm leading-relaxed text-white/85 md:text-base">{{ $banner->subtitle }}</p>
                                @endif
                                @if($banner->link)
                                    <a href="{{ $banner->link }}" class="btn-primary mt-7 bg-white text-ink hover:bg-white/90">
                                        {{ $banner->button_text ?: __('shop.view_all') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($banners->count() > 1)
                <div class="absolute inset-x-0 bottom-5 flex justify-center gap-2">
                    @foreach($banners as $index => $banner)
                        <button type="button" @click="active = {{ $index }}"
                                :class="active === {{ $index }} ? 'w-8 bg-white' : 'w-2 bg-white/50'"
                                class="h-0.5 rounded-full transition-all duration-300" aria-label="{{ __('shop.view_all') }} {{ $index + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
