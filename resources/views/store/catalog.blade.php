@extends('layouts.store')

@section('content')
    <div class="bg-marble border-b border-line">
        <div class="container-page py-12 md:py-16">
            <nav class="flex flex-wrap items-center gap-2 text-[0.72rem] uppercase tracking-[0.14em] text-muted" aria-label="breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-accent">{{ __('shop.home') }}</a>
                <span class="text-accent">/</span>
                @if($category)
                    @if($category->parent)
                        <a href="{{ $category->parent->url }}" class="transition hover:text-accent">{{ $category->parent->t('name') }}</a>
                        <span class="text-accent">/</span>
                    @endif
                    <span class="text-ink">{{ $category->t('name') }}</span>
                @elseif($collection)
                    <span class="text-ink">{{ $collection->t('name') }}</span>
                @else
                    <span class="text-ink">{{ __('shop.all_products') }}</span>
                @endif
            </nav>
            <h1 class="mt-5 font-heading text-[2.6rem] font-light leading-none md:text-[3.6rem]">{{ $title }}</h1>
            @if($description)
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted" dir="auto">{{ $description }}</p>
            @endif
            <span class="mt-7 block h-px w-20 bg-accent"></span>
        </div>
    </div>

    <div class="border-b border-line bg-surface">
        <div class="container-page flex items-center gap-2 overflow-x-auto py-4 no-scrollbar">
            <a href="{{ route('store.shop') }}" class="whitespace-nowrap {{ ! $category && ! $collection ? 'chip-active' : 'chip' }}">{{ __('shop.all_products') }}</a>
            @foreach($navCategories as $root)
                @php($isCurrent = $category && ($category->id === $root->id || $category->parent_id === $root->id))
                <a href="{{ $root->url }}" class="whitespace-nowrap {{ $isCurrent ? 'chip-active' : 'chip' }}">{{ $root->t('name') }}</a>
            @endforeach
        </div>
    </div>

    @if($category && $category->children->isNotEmpty())
        <div class="relative z-10 border-b border-line bg-canvas">
            <div class="container-page flex gap-2 overflow-x-auto py-3 no-scrollbar">
                @foreach($category->children as $child)
                    <a href="{{ $child->url }}" class="chip whitespace-nowrap bg-surface">{{ $child->t('name') }}</a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="container-page py-10 md:py-14" x-data="{ filtersOpen: false }">
        <div class="flex flex-col gap-10 lg:flex-row">
            {{-- Filters --}}
            <aside class="lg:w-64 lg:shrink-0">
                <button type="button" @click="filtersOpen = !filtersOpen"
                        class="flex w-full items-center justify-between border border-line px-4 py-3 text-[0.8rem] uppercase tracking-[0.12em] lg:hidden">
                    <span class="flex items-center gap-2"><x-icon name="sliders" :size="16" /> {{ __('shop.filters') }}</span>
                    <x-icon name="chevron-down" :size="16" />
                </button>

                <form method="GET" action="{{ url()->current() }}" x-show="filtersOpen || window.innerWidth >= 1024"
                      x-cloak class="mt-5 space-y-8 border border-line p-5 lg:mt-0 lg:block" x-data="{ open: null }">
                    @if(request('sort'))
                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                    @endif

                    <div>
                        <p class="eyebrow mb-3">{{ __('shop.colour') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($filters['colors'] as $color)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="color[]" value="{{ $color->id }}" class="peer sr-only"
                                           @checked(in_array($color->id, (array) request('color', [])))>
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full border border-line ring-offset-2 transition peer-checked:ring-2 peer-checked:ring-accent"
                                          style="background-color: {{ $color->hex }}" title="{{ $color->displayName() }}">
                                        <span class="sr-only">{{ $color->displayName() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="eyebrow mb-3">{{ __('shop.size') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($filters['sizes'] as $size)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="size[]" value="{{ $size->id }}" class="peer sr-only"
                                           @checked(in_array($size->id, (array) request('size', [])))>
                                    <span class="flex h-9 min-w-9 items-center justify-center border border-line px-2 text-xs transition peer-checked:border-accent peer-checked:bg-primary peer-checked:text-primary-fg">
                                        {{ $size->name }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="eyebrow mb-3">{{ __('shop.price') }}</p>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="{{ __('shop.min') }}"
                                   min="0" step="0.5" class="field-input" aria-label="{{ __('shop.min') }}">
                            <span class="text-muted">–</span>
                            <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="{{ __('shop.max') }}"
                                   min="0" step="0.5" class="field-input" aria-label="{{ __('shop.max') }}">
                        </div>
                    </div>

                    @if($filters['brands']->isNotEmpty())
                        <div>
                            <p class="eyebrow mb-3">{{ __('shop.brand') }}</p>
                            <select name="brand" class="field-input">
                                <option value="">{{ __('shop.all_brands') }}</option>
                                @foreach($filters['brands'] as $brand)
                                    <option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="space-y-2 text-sm">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="in_stock" value="1" @checked(request('in_stock'))
                                   class="rounded-none border-line text-primary focus:ring-accent">
                            {{ __('shop.in_stock_only') }}
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="on_sale" value="1" @checked(request('on_sale'))
                                   class="rounded-none border-line text-primary focus:ring-accent">
                            {{ __('shop.on_sale_only') }}
                        </label>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary btn-sm flex-1 whitespace-nowrap">{{ __('shop.apply_filters') }}</button>
                        <a href="{{ url()->current() }}" class="btn-outline btn-sm whitespace-nowrap">{{ __('admin.reset') }}</a>
                    </div>
                </form>
            </aside>

            {{-- Grid --}}
            <div class="flex-1">
                <div class="mb-7 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <p class="text-[0.78rem] uppercase tracking-[0.12em] text-muted">{{ trans_choice('shop.products_count', $products->total(), ['count' => $products->total()]) }}</p>
                    <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2.5 text-sm">
                        @foreach(request()->except('sort') as $key => $value)
                            @if(is_array($value))
                                @foreach($value as $item)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <label for="sort" class="whitespace-nowrap text-[0.78rem] uppercase tracking-[0.12em] text-muted">{{ __('shop.sort') }}</label>
                        <select id="sort" name="sort" onchange="this.form.submit()" class="field-input w-auto min-w-[11.5rem] py-2">
                            <option value="newest" @selected(request('sort') === 'newest')>{{ __('shop.sort_newest') }}</option>
                            <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('shop.sort_price_low') }}</option>
                            <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('shop.sort_price_high') }}</option>
                            <option value="popular" @selected(request('sort') === 'popular')>{{ __('shop.sort_popular') }}</option>
                            <option value="name" @selected(request('sort') === 'name')>{{ __('shop.sort_name') }}</option>
                        </select>
                    </form>
                </div>

                @if($products->isEmpty())
                    <div class="border border-dashed border-accent px-6 py-24 text-center">
                        <p class="font-heading text-3xl font-light">{{ __('shop.no_results') }}</p>
                        <p class="mt-3 text-sm text-muted">{{ __('shop.no_results_hint') }}</p>
                        <a href="{{ route('store.shop') }}" class="btn-outline mt-7">{{ __('shop.clear_filters') }}</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-12 md:grid-cols-3">
                        @foreach($products as $product)
                            <x-store.product-card :product="$product" :eager="$loop->first" />
                        @endforeach
                    </div>

                    <div class="mt-14">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
