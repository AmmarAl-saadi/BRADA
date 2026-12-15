@php($products = $data['products'] ?? collect())

@if($products->isNotEmpty())
    <section class="border-y border-line bg-canvas py-20 md:py-24">
        <div class="container-page">
            <div class="flex flex-col items-center text-center">
                <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') ?: __('homepage.sections.best_sellers') }}</p>
                <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: __('homepage.sections.best_sellers') }}</h2>
                <span class="mt-6 h-px w-16 bg-accent"></span>
            </div>

            <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-12 md:grid-cols-3 lg:grid-cols-4">
                @foreach($products as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>
@endif
