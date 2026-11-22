@php($categories = $data['categories'] ?? collect())

@if($categories->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="flex items-end justify-between">
            <div>
                <p class="eyebrow">{{ $section->subtitle ?: __('shop.shop') }}</p>
                <h2 class="mt-2 font-heading text-3xl md:text-4xl">{{ $section->title ?: __('homepage.shop_by_category') }}</h2>
            </div>
            <a href="{{ route('store.shop') }}" class="hidden text-sm link-underline sm:inline-block">{{ __('shop.view_all') }}</a>
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($categories as $category)
                <a href="{{ $category->url }}" class="group relative overflow-hidden rounded-brand bg-canvas">
                    <div class="aspect-[4/5]">
                        @if($category->image)
                            <img src="{{ media_url($category->image) }}" alt="{{ $category->t('name') }}" loading="lazy"
                                 class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <div class="flex h-full items-center justify-center bg-canvas">
                                <span class="font-heading text-2xl text-muted">{{ $category->t('name') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent p-5">
                        <p class="font-heading text-xl text-white">{{ $category->t('name') }}</p>
                        <p class="mt-1 text-xs uppercase tracking-widest text-white/70">{{ $category->activeProductCount() }} {{ __('cart.items') }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
