@php($categories = $data['categories'] ?? collect())

@if($categories->isNotEmpty())
    <section class="container-page py-20 md:py-24">
        <div class="flex flex-col items-center text-center">
            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') ?: __('shop.shop') }}</p>
            <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: __('homepage.shop_by_category') }}</h2>
            <span class="mt-6 h-px w-16 bg-accent"></span>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($categories as $category)
                @php($cutout = is_cutout_image($category->image))
                <a href="{{ $category->url }}" class="group relative block overflow-hidden border border-line bg-canvas transition hover:border-accent">
                    <div class="aspect-[4/5] overflow-hidden">
                        @if($category->image)
                            <img src="{{ media_url($category->image) }}" alt="{{ $category->t('name') }}" loading="lazy"
                                 class="h-full w-full transition duration-[900ms] group-hover:scale-[1.05] {{ $cutout ? 'object-contain p-5 pb-20 drop-shadow-[0_14px_18px_rgba(33,23,16,0.14)]' : 'object-cover' }}">
                        @else
                            <div class="flex h-full items-center justify-center bg-canvas">
                                <span class="font-heading text-6xl text-accent">{{ mb_substr($category->t('name'), 0, 1) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#120b06]/95 via-[#120b06]/45 to-transparent p-5 pt-24">
                        <p class="font-heading text-[1.75rem] leading-none text-white">{{ $category->t('name') }}</p>
                        <p class="mt-2 flex items-center gap-2 text-[0.7rem] uppercase tracking-[0.14em] text-[#f5e8d2]">
                            <span class="h-px w-5 bg-accent"></span>
                            {{ $category->activeProductCount() }} {{ __('cart.items') }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
