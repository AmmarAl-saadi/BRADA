@php($products = $data['products'] ?? collect())

@if($products->isNotEmpty())
    <section class="bg-canvas py-16 md:py-20">
        <div class="container-page">
            <div class="text-center">
                <p class="eyebrow">{{ $section->subtitle ?: __('homepage.sections.best_sellers') }}</p>
                <h2 class="mt-2 font-heading text-3xl md:text-4xl">{{ $section->title ?: __('homepage.sections.best_sellers') }}</h2>
            </div>

            <div class="mt-9 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
                @foreach($products as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>
@endif
