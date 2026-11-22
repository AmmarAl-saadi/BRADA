@php($products = $data['products'] ?? collect())
@php($collection = $data['collection'] ?? null)

@if($products->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ $section->subtitle }}</p>
                <h2 class="mt-2 font-heading text-3xl md:text-4xl">{{ $section->title ?: $collection?->t('name') }}</h2>
            </div>
            @if($collection)
                <a href="{{ $collection->url }}" class="text-sm link-underline">{{ __('shop.view_all') }}</a>
            @endif
        </div>

        <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4">
            @foreach($products as $product)
                <x-store.product-card :product="$product" />
            @endforeach
        </div>
    </section>
@endif
