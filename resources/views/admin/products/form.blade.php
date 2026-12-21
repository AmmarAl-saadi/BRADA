@extends('layouts.admin')

@section('title', $product->exists ? __('admin.edit_product') : __('admin.add_product'))

@section('content')
    <div x-data="{ tab: 'basics' }">
        <x-admin.page-header
            :title="$product->exists ? $product->name : __('admin.add_product')"
            :description="__('admin.product_form_hint')">
            <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
            @if($product->exists)
                <a href="{{ route('store.product', $product->slug) }}" target="_blank" class="admin-btn-secondary">
                    <x-icon name="external" :size="15" /> {{ __('admin.view_site') }}
                </a>
            @endif
        </x-admin.page-header>

        <div class="mb-4 flex gap-1 overflow-x-auto rounded-xl border border-stone-200 bg-white p-1">
            @foreach([
                'basics' => __('admin.tab_basics'),
                'pricing' => __('admin.tab_pricing'),
                'images' => __('admin.tab_images'),
                'variants' => __('admin.tab_variants'),
                'seo' => __('admin.tab_seo'),
                'visibility' => __('admin.tab_visibility'),
            ] as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-stone-900 text-white' : 'text-stone-600 hover:bg-stone-100'"
                        class="whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium transition">{{ $label }}</button>
            @endforeach
        </div>

        <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            @if($product->exists) @method('PUT') @endif

            {{-- Basics --}}
            <div x-show="tab === 'basics'" class="grid gap-6 lg:grid-cols-3">
                <div class="admin-card space-y-4 p-6 lg:col-span-2">
                    <div>
                        <label class="admin-label" for="name">{{ __('admin.product_name') }}</label>
                        <input id="name" name="name" required class="admin-input" value="{{ old('name', $product->name) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="slug">{{ __('admin.slug') }}</label>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-stone-400">/product/</span>
                            <input id="slug" name="slug" required class="admin-input" value="{{ old('slug', $product->slug) }}">
                        </div>
                    </div>
                    <div>
                        <label class="admin-label" for="short_description">{{ __('admin.short_description') }}</label>
                        <textarea id="short_description" name="short_description" rows="2" class="admin-input">{{ old('short_description', $product->short_description) }}</textarea>
                    </div>
                    <div>
                        <label class="admin-label" for="description">{{ __('admin.description') }}</label>
                        <textarea id="description" name="description" rows="10" class="admin-input">{{ old('description', $product->description) }}</textarea>
                        <p class="mt-1 text-xs text-stone-500">{{ __('admin.description_hint') }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="admin-label" for="material_care">{{ __('admin.material_care') }}</label>
                            <textarea id="material_care" name="material_care" rows="3" class="admin-input">{{ old('material_care', $product->material_care) }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label" for="shipping_returns">{{ __('admin.shipping_returns') }}</label>
                            <textarea id="shipping_returns" name="shipping_returns" rows="3" class="admin-input">{{ old('shipping_returns', $product->shipping_returns) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="admin-card space-y-4 p-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.organisation') }}</h2>
                        <div>
                            <label class="admin-label" for="category_id">{{ __('admin.sidebar.categories') }}</label>
                            <select id="category_id" name="category_id" class="admin-input">
                                <option value="">{{ __('admin.none') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>
                                        {{ $category->parent ? $category->parent->name.' — ' : '' }}{{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="admin-label" for="brand_id">{{ __('admin.sidebar.brands') }}</label>
                            <select id="brand_id" name="brand_id" class="admin-input">
                                <option value="">{{ __('admin.none') }}</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="admin-label" for="tags">{{ __('admin.tags') }}</label>
                            <input id="tags" name="tags" class="admin-input" value="{{ old('tags', $tagString) }}" placeholder="linen, summer, new">
                        </div>
                        <div>
                            <label class="admin-label" for="size_guide_id">{{ __('admin.size_guide') }}</label>
                            <select id="size_guide_id" name="size_guide_id" class="admin-input">
                                <option value="">{{ __('admin.none') }}</option>
                                @foreach($pages as $page)
                                    <option value="{{ $page->id }}" @selected(old('size_guide_id', $product->size_guide_id) == $page->id)>{{ $page->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="admin-card space-y-4 p-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.arabic') }}</h2>
                        <div>
                            <label class="admin-label" for="ar_name">{{ __('admin.product_name') }}</label>
                            <input id="ar_name" name="translations[ar][name]" dir="rtl" class="admin-input" value="{{ old('translations.ar.name', $arabic['name'] ?? '') }}">
                        </div>
                        <div>
                            <label class="admin-label" for="ar_short">{{ __('admin.short_description') }}</label>
                            <textarea id="ar_short" name="translations[ar][short_description]" dir="rtl" rows="2" class="admin-input">{{ old('translations.ar.short_description', $arabic['short_description'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label" for="ar_description">{{ __('admin.description') }}</label>
                            <textarea id="ar_description" name="translations[ar][description]" dir="rtl" rows="5" class="admin-input">{{ old('translations.ar.description', $arabic['description'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label" for="ar_material_care">{{ __('admin.material_care') }}</label>
                            <textarea id="ar_material_care" name="translations[ar][material_care]" dir="rtl" rows="3" class="admin-input">{{ old('translations.ar.material_care', $arabic['material_care'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label" for="ar_shipping_returns">{{ __('admin.shipping_returns') }}</label>
                            <textarea id="ar_shipping_returns" name="translations[ar][shipping_returns]" dir="rtl" rows="3" class="admin-input">{{ old('translations.ar.shipping_returns', $arabic['shipping_returns'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label" for="ar_badge">{{ __('admin.badge') }}</label>
                            <input id="ar_badge" name="translations[ar][badge]" dir="rtl" class="admin-input" value="{{ old('translations.ar.badge', $arabic['badge'] ?? '') }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pricing --}}
            <div x-show="tab === 'pricing'" x-cloak class="admin-card max-w-2xl space-y-4 p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.tab_pricing') }}</h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="admin-label" for="base_price">{{ __('admin.price') }} ({{ setting('currency.symbol') }})</label>
                        <input id="base_price" type="number" step="0.001" min="0" name="base_price" required class="admin-input" value="{{ old('base_price', $product->base_price ?? 0) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="compare_at_price">{{ __('admin.compare_price') }}</label>
                        <input id="compare_at_price" type="number" step="0.001" min="0" name="compare_at_price" class="admin-input" value="{{ old('compare_at_price', $product->compare_at_price) }}">
                        <p class="mt-1 text-xs text-stone-500">{{ __('admin.compare_hint') }}</p>
                    </div>
                    <div>
                        <label class="admin-label" for="cost_price">{{ __('admin.cost_price') }}</label>
                        <input id="cost_price" type="number" step="0.001" min="0" name="cost_price" class="admin-input" value="{{ old('cost_price', $product->cost_price) }}">
                    </div>
                </div>
                <p class="rounded-lg bg-stone-50 p-3 text-xs text-stone-500">{{ __('admin.price_hint') }}</p>
            </div>

            {{-- Images --}}
            <div x-show="tab === 'images'" x-cloak class="space-y-6">
                <div class="admin-card p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.images') }}</h2>

                    @if($product->exists)
                        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach($product->images as $image)
                                <div class="rounded-xl border border-stone-200 p-3">
                                    <div class="aspect-editorial overflow-hidden rounded-lg bg-stone-100">
                                        <img src="{{ media_url($image->path) }}" alt="" class="h-full w-full object-cover">
                                    </div>
                                    {{-- Controls belong to the hidden per-image form rendered after the main form,
                                         because HTML does not allow a form inside the product form. --}}
                                    <div class="mt-2 space-y-2">
                                        <input name="alt" form="image-form-{{ $image->id }}" value="{{ $image->alt }}" class="admin-input text-xs" placeholder="Alt text">
                                        <select name="color_id" form="image-form-{{ $image->id }}" class="admin-input text-xs">
                                            <option value="">{{ __('admin.any_colour') }}</option>
                                            @foreach($colors as $color)
                                                <option value="{{ $color->id }}" @selected($image->color_id === $color->id)>{{ $color->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="kind" form="image-form-{{ $image->id }}" class="admin-input text-xs" aria-label="{{ __('admin.image_kind') }}">
                                            @foreach(['front' => __('admin.image_kind_front'), 'back' => __('admin.image_kind_back'), 'profile' => __('admin.image_kind_profile')] as $kindValue => $kindLabel)
                                                <option value="{{ $kindValue }}" @selected(($image->kind ?? 'front') === $kindValue)>{{ $kindLabel }}</option>
                                            @endforeach
                                        </select>
                                        <div class="flex items-center justify-between">
                                            <label class="flex items-center gap-1.5 text-xs">
                                                <input type="checkbox" name="is_main" value="1" form="image-form-{{ $image->id }}" @checked($image->is_main) class="rounded border-stone-300">
                                                {{ __('admin.main_image') }}
                                            </label>
                                            <button type="submit" form="image-form-{{ $image->id }}" class="text-xs font-medium text-stone-700 underline">{{ __('admin.save') }}</button>
                                        </div>
                                    </div>
                                    <div class="mt-1">
                                        <button type="submit" form="image-delete-{{ $image->id }}" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ __('admin.save_first') }}</p>
                    @endif
                </div>

                <div class="admin-card p-6">
                    <label class="admin-label" for="images">{{ __('admin.upload_images') }}</label>
                    <input id="images" type="file" name="images[]" multiple accept="image/*" class="admin-input">
                    <p class="mt-1 text-xs text-stone-500">{{ __('admin.upload_hint') }}</p>
                </div>
            </div>

            {{-- Variants --}}
            <div x-show="tab === 'variants'" x-cloak class="space-y-6">
                @if($product->exists)
                    <div class="admin-card p-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.generate_variants') }}</h2>
                        <p class="mt-1 text-xs text-stone-500">{{ __('admin.generate_hint') }}</p>
                        {{-- Controls belong to the hidden variants form rendered after the main form. --}}
                        <div class="mt-4 space-y-4">
                            <div>
                                <p class="admin-label">{{ __('admin.colours') }}</p>
                                <div class="flex flex-wrap gap-3">
                                    @foreach($colors as $color)
                                        <label class="flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-1.5 text-sm">
                                            <input type="checkbox" name="color_ids[]" value="{{ $color->id }}" form="variants-form-{{ $product->id }}" @checked(in_array($color->id, old('color_ids', $selectedColors))) class="rounded border-stone-300">
                                            <span class="h-3 w-3 rounded-full border border-stone-300" style="background-color: {{ $color->hex }}"></span>
                                            {{ $color->name }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <p class="admin-label">{{ __('admin.sizes') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($sizes as $size)
                                        <label class="flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-1.5 text-sm">
                                            <input type="checkbox" name="size_ids[]" value="{{ $size->id }}" form="variants-form-{{ $product->id }}" @checked(in_array($size->id, old('size_ids', $selectedSizes))) class="rounded border-stone-300">
                                            {{ $size->name }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <button type="submit" form="variants-form-{{ $product->id }}" class="admin-btn-secondary">{{ __('admin.generate_variants') }}</button>
                        </div>
                    </div>
                @endif

                <div class="admin-card overflow-hidden">
                    <div class="border-b border-stone-200 p-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.variants') }}</h2>
                        <p class="mt-1 text-xs text-stone-500">{{ __('admin.variants_hint') }}</p>
                    </div>

                    @if($product->exists && $product->variants->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="table-base">
                                <thead>
                                    <tr>
                                        <th>{{ __('admin.variant') }}</th>
                                        <th>{{ __('admin.sku') }}</th>
                                        <th>{{ __('admin.price_override') }}</th>
                                        <th>{{ __('admin.stock') }}</th>
                                        <th>{{ __('admin.low_stock_threshold') }}</th>
                                        <th>{{ __('admin.active') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($product->variants as $variant)
                                        <tr>
                                            <td>
                                                <div class="flex items-center gap-2">
                                                    @if($variant->color)
                                                        <span class="h-3.5 w-3.5 rounded-full border border-stone-300" style="background-color: {{ $variant->color->hex }}"></span>
                                                    @endif
                                                    <span>{{ $variant->label ?: '—' }}</span>
                                                </div>
                                            </td>
                                            <td><input name="variants[{{ $variant->id }}][sku]" value="{{ $variant->sku }}" class="admin-input w-40 text-xs"></td>
                                            <td><input type="number" step="0.001" min="0" name="variants[{{ $variant->id }}][price]" value="{{ $variant->price }}" class="admin-input w-28 text-xs" placeholder="{{ $product->base_price }}"></td>
                                            <td><input type="number" min="0" name="variants[{{ $variant->id }}][stock]" value="{{ $variant->stock }}" class="admin-input w-20 text-xs"></td>
                                            <td><input type="number" min="0" name="variants[{{ $variant->id }}][low_stock_threshold]" value="{{ $variant->low_stock_threshold }}" class="admin-input w-20 text-xs"></td>
                                            <td>
                                                <input type="hidden" name="variants[{{ $variant->id }}][is_active]" value="0">
                                                <input type="checkbox" name="variants[{{ $variant->id }}][is_active]" value="1" @checked($variant->is_active) class="rounded border-stone-300">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="p-6 text-sm text-stone-500">{{ $product->exists ? __('admin.no_variants') : __('admin.save_first') }}</p>
                    @endif
                </div>
            </div>

            {{-- SEO --}}
            <div x-show="tab === 'seo'" x-cloak class="admin-card max-w-2xl space-y-4 p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.tab_seo') }}</h2>
                <div>
                    <label class="admin-label" for="meta_title">{{ __('admin.meta_title') }}</label>
                    <input id="meta_title" name="meta_title" class="admin-input" value="{{ old('meta_title', $product->meta_title) }}">
                </div>
                <div>
                    <label class="admin-label" for="meta_description">{{ __('admin.meta_description') }}</label>
                    <textarea id="meta_description" name="meta_description" rows="3" class="admin-input">{{ old('meta_description', $product->meta_description) }}</textarea>
                </div>
                <div class="rounded-lg border border-stone-200 bg-stone-50 p-4 text-sm">
                    <p class="text-xs text-emerald-700">{{ Str::of(config('app.url'))->replace('http://', '')->replace('https://', '') }}/product/{{ $product->slug ?: 'your-product' }}</p>
                    <p class="mt-1 text-base text-blue-800">{{ $product->meta_title ?: ($product->name ?: __('admin.product_name')) }}</p>
                    <p class="mt-0.5 line-clamp-2 text-xs text-stone-600">{{ $product->meta_description ?: Str::limit(strip_tags((string) $product->short_description), 150) }}</p>
                </div>
            </div>

            {{-- Visibility --}}
            <div x-show="tab === 'visibility'" x-cloak class="admin-card max-w-2xl space-y-4 p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.tab_visibility') }}</h2>
                <div>
                    <label class="admin-label" for="status">{{ __('admin.status') }}</label>
                    <select id="status" name="status" class="admin-input">
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $product->status ?? 'draft') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="published_at">{{ __('admin.publish_date') }}</label>
                    <input id="published_at" type="datetime-local" name="published_at" class="admin-input"
                           value="{{ old('published_at', $product->published_at?->format('Y-m-d\TH:i')) }}">
                    <p class="mt-1 text-xs text-stone-500">{{ __('admin.publish_date_hint') }}</p>
                </div>
                <div>
                    <label class="admin-label" for="badge">{{ __('admin.badge') }}</label>
                    <input id="badge" name="badge" class="admin-input" value="{{ old('badge', $product->badge) }}" placeholder="{{ __('admin.badge_hint') }}">
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                    {{ __('admin.featured') }}
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_new" value="0">
                    <input type="checkbox" name="is_new" value="1" @checked(old('is_new', $product->is_new)) class="rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                    {{ __('admin.mark_new') }}
                </label>
            </div>

            <div class="sticky bottom-0 mt-6 flex items-center justify-between gap-3 rounded-xl border border-stone-200 bg-white/95 p-3 backdrop-blur">
                <div class="flex items-center gap-2">
                    @if($product->exists)
                        <a href="{{ route('store.product', $product->slug) }}" target="_blank" class="admin-btn-secondary">{{ __('admin.preview') }}</a>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>
                    <button type="submit" class="admin-btn-primary">{{ $product->exists ? __('admin.save') : __('admin.save_continue') }}</button>
                </div>
            </div>
        </form>

        @if($product->exists)
            <form id="variants-form-{{ $product->id }}" method="POST" action="{{ route('admin.products.variants.generate', $product) }}" class="hidden">
                @csrf
            </form>
            @foreach($product->images as $image)
                <form id="image-form-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.update', [$product, $image]) }}" class="hidden">
                    @csrf @method('PATCH')
                </form>
                <form id="image-delete-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" class="hidden" data-confirm="{{ __('admin.confirm_delete') }}">
                    @csrf @method('DELETE')
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-6" data-confirm="{{ __('admin.confirm_delete') }}">
                @csrf @method('DELETE')
                <button type="submit" class="admin-btn-danger">{{ __('admin.move_to_trash') }}</button>
            </form>
        @endif
    </div>
@endsection
