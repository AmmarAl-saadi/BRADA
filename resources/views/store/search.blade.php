@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <h1 class="font-heading text-4xl">{{ __('search.title') }}</h1>

        <form method="GET" action="{{ route('store.search') }}" x-data="{ q: @js($term) }"
              class="mt-6 flex max-w-4xl items-center gap-2 border-b border-line pb-3" role="search">
            <x-icon name="search" :size="20" class="text-muted" />
            <input type="search" name="q" x-model="q" placeholder="{{ __('search.placeholder') }}" autofocus
                   class="w-full border-0 bg-transparent p-0 text-lg placeholder:text-muted focus:ring-0">
            <button type="button" x-show="q.length > 0" x-cloak @click="q = ''"
                    class="p-1.5 text-muted transition hover:text-ink" aria-label="{{ __('shop.close') }}">
                <x-icon name="close" :size="16" />
            </button>
            <button type="submit" class="btn-primary btn-sm shrink-0">{{ __('shop.search') }}</button>
        </form>

        @if($term !== '')
            <p class="mt-6 text-sm text-muted">{{ __('search.results_for', ['term' => $term]) }} — {{ $products->total() }}</p>
        @endif

        @if($products->isEmpty())
            <div class="mt-12 border border-dashed border-line py-16 text-center">
                <p class="font-heading text-2xl">{{ __('search.no_results', ['term' => $term ?: '—']) }}</p>
                <p class="mt-2 text-sm text-muted">{{ __('shop.no_results_hint') }}</p>
            </div>

            @if($categories->isNotEmpty())
                <div class="mt-10">
                    <p class="eyebrow mb-3">{{ __('search.browse') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($categories as $category)
                            <a href="{{ $category->url }}" class="chip hover:border-primary hover:text-ink">{{ $category->t('name') }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($popular->isNotEmpty())
                <div class="mt-12">
                    <h2 class="font-heading text-2xl">{{ __('search.popular') }}</h2>
                    <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4">
                        @foreach($popular as $product)
                            <x-store.product-card :product="$product" />
                        @endforeach
                    </div>
                </div>
            @endif
        @else
            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4">
                @foreach($products as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-10">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
