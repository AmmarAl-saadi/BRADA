@php($products = $data['products'] ?? collect())

@if($products->isNotEmpty())
    <section class="container-page py-20 md:py-24">
        <div class="flex flex-col items-center text-center">
            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') ?: __('shop.new_in') }}</p>
            <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: __('homepage.sections.new_arrivals') }}</h2>
            <span class="mt-6 h-px w-16 bg-accent"></span>
        </div>

        <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-12 md:grid-cols-3 lg:grid-cols-4">
            @foreach($products as $product)
                <x-store.product-card :product="$product" :eager="$loop->first" />
            @endforeach
        </div>

        <div class="mt-12 text-center">
            <a href="{{ route('store.shop', ['sort' => 'newest']) }}" class="btn-outline">{{ __('shop.view_all') }}</a>
        </div>
    </section>
@endif
