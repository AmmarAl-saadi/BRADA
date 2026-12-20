@php($products = $data['products'] ?? collect())

@if($products->isNotEmpty())
    <section class="relative overflow-hidden border-y border-line bg-marble py-16 md:py-24">
        <div class="container-page">
            <div class="flex flex-col items-center text-center">
                <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') ?: __('rack.eyebrow') }}</p>
                <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: __('rack.title') }}</h2>
                <span class="mt-6 h-px w-16 bg-accent"></span>
            </div>

            <div class="mt-8">
                @include('store.partials.rack-stage', ['products' => $products])
            </div>
        </div>
    </section>
@endif
