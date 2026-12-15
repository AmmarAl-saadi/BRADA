@php($products = $data['products'] ?? collect())
@php($collection = $data['collection'] ?? null)

@if($products->isNotEmpty())
    <section class="container-page py-20 md:py-24">
        <div class="flex flex-col items-center text-center">
            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') }}</p>
            <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: $collection?->t('name') }}</h2>
            <span class="mt-6 h-px w-16 bg-accent"></span>
        </div>

        <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-12 md:grid-cols-4">
            @foreach($products as $product)
                <x-store.product-card :product="$product" />
            @endforeach
        </div>

        @if($collection)
            <div class="mt-12 text-center">
                <a href="{{ $collection->url }}" class="btn-outline">{{ __('shop.view_all') }}</a>
            </div>
        @endif
    </section>
@endif
