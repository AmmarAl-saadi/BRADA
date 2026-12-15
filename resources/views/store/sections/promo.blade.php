@php($banner = $data['banner'] ?? null)

@if($banner)
    <section class="relative overflow-hidden">
        <div class="relative h-[440px] w-full md:h-[540px]">
            <img src="{{ media_url($banner->image_desktop) }}" alt="{{ $banner->t('title') }}" loading="lazy" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-r from-[#160e08]/85 via-[#160e08]/45 to-transparent"></div>
            <div class="absolute inset-0 flex items-center">
                <div class="container-page">
                    <div class="max-w-xl text-[#f6ead3]">
                        <p class="flex items-center gap-3 text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">
                            <span class="h-px w-8 bg-accent"></span>
                            {{ $section->t('title') ?: __('shop.sale') }}
                        </p>
                        <h2 class="mt-4 font-heading text-4xl font-light leading-[1.05] md:text-[3.3rem]">{{ $banner->t('title') }}</h2>
                        @if($banner->t('subtitle'))
                            <p class="mt-4 max-w-md text-sm leading-relaxed text-[#e6d8c0]/85">{{ $banner->t('subtitle') }}</p>
                        @endif
                        @if($banner->link)
                            <a href="{{ $banner->link }}" class="btn mt-8 border border-accent px-9 py-3.5 text-accent transition hover:bg-accent hover:text-accent-fg">
                                {{ $banner->t('button_text') ?: __('shop.explore') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
