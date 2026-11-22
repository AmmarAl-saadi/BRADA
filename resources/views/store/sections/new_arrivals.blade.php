@php($products = $data['products'] ?? collect())

@if($products->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ $section->subtitle ?: __('shop.new_in') }}</p>
                <h2 class="mt-2 font-heading text-3xl md:text-4xl">{{ $section->title ?: __('homepage.sections.new_arrivals') }}</h2>
            </div>
            <a href="{{ route('store.shop', ['sort' => 'newest']) }}" class="hidden text-sm link-underline sm:inline-block">{{ __('shop.view_all') }}</a>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
            @foreach($products as $product)
                <x-store.product-card :product="$product" :eager="$loop->first" />
            @endforeach
        </div>
    </section>
@endif
