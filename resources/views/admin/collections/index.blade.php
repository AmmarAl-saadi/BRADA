@extends('layouts.admin')

@section('title', __('admin.sidebar.collections'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.collections')" :description="__('admin.collections_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <div class="space-y-4">
            @forelse($collections as $collection)
                <details class="admin-card p-5">
                    <summary class="flex cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $collection->name }}</p>
                            <p class="text-xs text-stone-500">
                                {{ $collection->type === 'manual' ? __('admin.manual_collection') : __('admin.rule_collection') }}
                                · {{ $collection->products_count }} {{ __('admin.products') }}
                            </p>
                        </div>
                        <x-admin.status-pill :label="$collection->is_active ? __('admin.published') : __('admin.hidden')" :color="$collection->is_active ? 'emerald' : 'stone'" />
                    </summary>

                    <form method="POST" action="{{ route('admin.collections.update', $collection) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <div>
                            <label class="admin-label">{{ __('admin.name') }}</label>
                            <input name="name" required class="admin-input" value="{{ $collection->name }}">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.slug') }}</label>
                            <input name="slug" class="admin-input" value="{{ $collection->slug }}">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.type') }}</label>
                            <select name="type" class="admin-input">
                                <option value="manual" @selected($collection->type === 'manual')>{{ __('admin.manual_collection') }}</option>
                                <option value="rules" @selected($collection->type === 'rules')>{{ __('admin.rule_collection') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.image') }}</label>
                            <input type="file" name="image" accept="image/*" class="admin-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="admin-label">{{ __('admin.description') }}</label>
                            <textarea name="description" rows="2" class="admin-input">{{ $collection->description }}</textarea>
                        </div>
                        <div class="sm:col-span-2 grid gap-2 rounded-lg bg-stone-50 p-3 text-sm sm:grid-cols-2">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="rules[on_sale]" value="1" @checked($collection->rules['on_sale'] ?? false) class="rounded border-stone-300">
                                {{ __('admin.rule_on_sale') }}
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="rules[featured]" value="1" @checked($collection->rules['featured'] ?? false) class="rounded border-stone-300">
                                {{ __('admin.featured') }}
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="rules[new]" value="1" @checked($collection->rules['new'] ?? false) class="rounded border-stone-300">
                                {{ __('admin.mark_new') }}
                            </label>
                            <div>
                                <label class="admin-label text-xs">{{ __('admin.limit') }}</label>
                                <input type="number" name="rules[limit]" min="1" max="48" class="admin-input" value="{{ $collection->rules['limit'] ?? 8 }}">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="admin-label">{{ __('admin.manual_products') }}</label>
                            <select name="product_ids[]" multiple size="6" class="admin-input">
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" @selected($collection->products->contains($product->id))>{{ $product->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-stone-500">{{ __('admin.manual_products_hint') }}</p>
                        </div>
                        <label class="flex items-center gap-2 text-sm sm:col-span-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($collection->is_active) class="rounded border-stone-300">
                            {{ __('admin.visible_on_site') }}
                        </label>
                        <div class="flex items-center gap-2 sm:col-span-2">
                            <button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.collections.destroy', $collection) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                    </form>
                </details>
            @empty
                <x-admin.empty :title="__('admin.no_results')" :text="__('admin.collections_intro')" />
            @endforelse
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_collection') }}</h2>
            <form method="POST" action="{{ route('admin.collections.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="admin-label" for="name">{{ __('admin.name') }}</label>
                    <input id="name" name="name" required class="admin-input" value="{{ old('name') }}">
                </div>
                <div>
                    <label class="admin-label" for="type">{{ __('admin.type') }}</label>
                    <select id="type" name="type" class="admin-input">
                        <option value="rules">{{ __('admin.rule_collection') }}</option>
                        <option value="manual">{{ __('admin.manual_collection') }}</option>
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="description">{{ __('admin.description') }}</label>
                    <textarea id="description" name="description" rows="2" class="admin-input">{{ old('description') }}</textarea>
                </div>
                <div class="space-y-2 rounded-lg bg-stone-50 p-3 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="rules[on_sale]" value="1" class="rounded border-stone-300">
                        {{ __('admin.rule_on_sale') }}
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="rules[featured]" value="1" class="rounded border-stone-300">
                        {{ __('admin.featured') }}
                    </label>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-stone-300">
                    {{ __('admin.visible_on_site') }}
                </label>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_collection') }}</button>
            </form>
        </div>
    </div>
@endsection
