@php($banner = $data['banner'] ?? null)

@if($banner)
    <section class="relative overflow-hidden">
        <div class="relative h-[420px] w-full md:h-[520px]">
            <img src="{{ media_url($banner->image_desktop) }}" alt="{{ $banner->title }}" loading="lazy" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-black/40"></div>
            <div class="absolute inset-0 flex items-center">
                <div class="container-page">
                    <div class="max-w-lg text-white">
                        <p class="eyebrow text-white/70">{{ $section->title ?: __('shop.sale') }}</p>
                        <h2 class="mt-3 font-heading text-4xl md:text-5xl">{{ $banner->title }}</h2>
                        @if($banner->subtitle)
                            <p class="mt-4 text-sm leading-relaxed text-white/85">{{ $banner->subtitle }}</p>
                        @endif
                        @if($banner->link)
                            <a href="{{ $banner->link }}" class="btn-outline mt-7 border-white text-white hover:bg-white hover:text-ink">
                                {{ $banner->button_text ?: __('shop.explore') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
