@extends('layouts.admin')

@section('title', __('admin.sidebar.products'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.products')" :description="__('admin.products_intro')">
        @can('products.manage')
            <a href="{{ route('admin.products.create') }}" class="admin-btn-primary">
                <x-icon name="plus" :size="16" /> {{ __('admin.add_product') }}
            </a>
        @endcan
    </x-admin.page-header>

    <form method="GET" class="admin-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-48 flex-1">
            <label class="admin-label" for="q">{{ __('admin.search') }}</label>
            <input id="q" name="q" value="{{ request('q') }}" class="admin-input" placeholder="{{ __('admin.search_products') }}">
        </div>
        <div>
            <label class="admin-label" for="status">{{ __('admin.status') }}</label>
            <select id="status" name="status" class="admin-input">
                <option value="">{{ __('admin.any') }}</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="admin-label" for="category">{{ __('admin.sidebar.categories') }}</label>
            <select id="category" name="category" class="admin-input">
                <option value="">{{ __('admin.any') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 pb-2.5 text-sm text-stone-600">
            <input type="checkbox" name="low_stock" value="1" @checked(request('low_stock')) class="rounded border-stone-300 text-stone-900 focus:ring-stone-900">
            {{ __('admin.low_stock') }}
        </label>
        <button type="submit" class="admin-btn-secondary">{{ __('admin.filter') }}</button>
        <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary">{{ __('admin.reset') }}</a>
    </form>

    <form method="POST" action="{{ route('admin.products.bulk') }}" id="bulk-form" class="admin-card overflow-hidden">
        @csrf
        <div class="flex flex-wrap items-center gap-2 border-b border-stone-200 bg-stone-50 p-3">
            <select name="action" class="admin-input w-auto" aria-label="{{ __('admin.bulk_action') }}">
                <option value="publish">{{ __('admin.publish') }}</option>
                <option value="unpublish">{{ __('admin.unpublish') }}</option>
                <option value="feature">{{ __('admin.feature') }}</option>
                <option value="unfeature">{{ __('admin.unfeature') }}</option>
                <option value="category">{{ __('admin.change_category') }}</option>
                <option value="discount">{{ __('admin.apply_discount') }}</option>
                <option value="delete">{{ __('admin.delete') }}</option>
            </select>
            <select name="category_id" class="admin-input w-auto">
                <option value="">{{ __('admin.sidebar.categories') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <input type="number" name="discount" min="0" max="90" step="1" placeholder="%" class="admin-input w-20">
            <button type="submit" class="admin-btn-secondary">{{ __('admin.apply') }}</button>
            <span class="ms-auto text-xs text-stone-500">{{ __('admin.bulk_hint') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th class="w-10"><input type="checkbox" id="select-all" class="rounded border-stone-300 text-stone-900 focus:ring-stone-900"></th>
                        <th>{{ __('admin.product') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th>{{ __('admin.price') }}</th>
                        <th>{{ __('admin.stock') }}</th>
                        <th>{{ __('admin.sidebar.categories') }}</th>
                        <th class="text-end">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $product->id }}" class="row-check rounded border-stone-300 text-stone-900 focus:ring-stone-900"></td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-10 shrink-0 overflow-hidden rounded bg-stone-100">
                                        @if($product->main_image)
                                            <img src="{{ media_url($product->main_image) }}" alt="" class="h-full w-full object-cover">
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="block truncate font-medium hover:underline">{{ $product->name }}</a>
                                        <p class="truncate text-xs text-stone-500">{{ $product->variants_count }} {{ __('admin.variants') }} · {{ $product->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <x-admin.status-pill :label="$product->statusEnum()->label()" :color="$product->statusEnum()->color()" />
                            </td>
                            <td class="whitespace-nowrap">
                                {{ money($product->base_price) }}
                                @if($product->is_on_sale)
                                    <span class="block text-xs text-stone-400 line-through">{{ money($product->compare_at_price) }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="{{ $product->total_stock === 0 ? 'text-red-600' : '' }}">{{ $product->total_stock }}</span>
                            </td>
                            <td class="text-stone-500">{{ $product->category?->name ?? '—' }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    @can('products.manage')
                                        <a href="{{ route('admin.products.edit', $product) }}" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" title="{{ __('admin.edit') }}">
                                            <x-icon name="edit" :size="16" />
                                        </a>
                                        <a href="{{ route('admin.products.duplicate', $product) }}" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" title="{{ __('admin.duplicate') }}">
                                            <x-icon name="document" :size="16" />
                                        </a>
                                    @endcan
                                    <a href="{{ route('store.product', $product->slug) }}" target="_blank" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" title="{{ __('admin.view_site') }}">
                                        <x-icon name="external" :size="16" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <x-admin.empty :title="__('admin.no_results')" :text="__('admin.no_results_hint')">
                                    <x-slot:action>
                                        @can('products.manage')
                                            <a href="{{ route('admin.products.create') }}" class="admin-btn-primary">{{ __('admin.add_product') }}</a>
                                        @endcan
                                    </x-slot:action>
                                </x-admin.empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection

@push('scripts')
    <script>
        document.getElementById('select-all')?.addEventListener('change', (event) => {
            document.querySelectorAll('.row-check').forEach((box) => { box.checked = event.target.checked; });
        });
        document.getElementById('bulk-form')?.addEventListener('submit', (event) => {
            if (!document.querySelector('.row-check:checked')) {
                event.preventDefault();
                alert('{{ __('admin.bulk_select') }}');
            }
        });
    </script>
@endpush
