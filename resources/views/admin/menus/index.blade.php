@extends('layouts.admin')

@section('title', __('admin.sidebar.menus'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.menus')" :description="__('admin.menus_intro')" />

    <div class="grid gap-6 lg:grid-cols-3">
        @foreach($menus as $menu)
            <div class="admin-card p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ $menu->name }}</h2>
                <p class="text-xs text-stone-500">{{ $menu->location }}</p>

                <ul class="mt-4 space-y-2">
                    @foreach($menu->allItems as $item)
                        <li class="rounded-lg border border-stone-200 p-3 text-sm" x-data="{ edit: false }">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate font-medium">{{ $item->label }}</p>
                                    <p class="truncate text-xs text-stone-500">
                                        {{ $item->type }}: {{ $item->target }}
                                        @if($item->parent_id) · ↳ @endif
                                    </p>
                                </div>
                                <button type="button" @click="edit = !edit" class="text-stone-400 hover:text-stone-700" aria-label="{{ __('admin.edit') }}">
                                    <x-icon name="edit" :size="14" />
                                </button>
                            </div>

                            <form method="POST" action="{{ route('admin.menus.items.update', $item) }}" x-show="edit" x-cloak class="mt-2 space-y-2">
                                @csrf @method('PUT')
                                <input name="label" value="{{ $item->label }}" class="admin-input text-xs">
                                <input name="translations[ar][label]" value="{{ $item->translation('ar', 'label') }}" dir="rtl" placeholder="{{ __('settings.fields.arabic_label') }}" class="admin-input text-xs">
                                <select name="type" class="admin-input text-xs">
                                    @foreach(['url', 'category', 'page', 'collection'] as $type)
                                        <option value="{{ $type }}" @selected($item->type === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                                <input name="target" value="{{ $item->target }}" class="admin-input text-xs">
                                <div class="flex gap-2">
                                    <button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.menus.items.destroy', $item) }}" class="mt-1">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="mt-4 space-y-2 border-t border-stone-200 pt-4">
                    @csrf
                    <input name="label" required placeholder="{{ __('admin.label') }}" class="admin-input text-sm">
                    <input name="translations[ar][label]" placeholder="{{ __('settings.fields.arabic_label') }}" dir="rtl" class="admin-input text-sm">
                    <select name="type" class="admin-input text-sm">
                        <option value="url">url</option>
                        <option value="category">category</option>
                        <option value="page">page</option>
                        <option value="collection">collection</option>
                    </select>
                    <input name="target" required placeholder="/shop, about, women…" class="admin-input text-sm">
                    <select name="parent_id" class="admin-input text-sm">
                        <option value="">{{ __('admin.top_level') }}</option>
                        @foreach($menu->items as $parent)
                            <option value="{{ $parent->id }}">↳ {{ $parent->label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="admin-btn-secondary w-full">{{ __('admin.add_link') }}</button>
                </form>
            </div>
        @endforeach
    </div>

    <div class="admin-card mt-6 p-5 text-sm">
        <p class="text-xs uppercase tracking-wider text-stone-400">{{ __('admin.available_targets') }}</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-3 text-xs text-stone-600">
            <div>
                <p class="font-medium text-stone-900">{{ __('admin.sidebar.categories') }}</p>
                <p class="mt-1">{{ $categories->pluck('slug')->take(8)->implode(', ') }}</p>
            </div>
            <div>
                <p class="font-medium text-stone-900">{{ __('admin.sidebar.pages') }}</p>
                <p class="mt-1">{{ $pages->pluck('slug')->take(8)->implode(', ') }}</p>
            </div>
            <div>
                <p class="font-medium text-stone-900">{{ __('admin.sidebar.collections') }}</p>
                <p class="mt-1">{{ $collections->pluck('slug')->take(8)->implode(', ') }}</p>
            </div>
        </div>
    </div>
@endsection
