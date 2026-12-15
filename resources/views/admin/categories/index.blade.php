@extends('layouts.admin')

@section('title', __('admin.sidebar.categories'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.categories')" :description="__('admin.categories_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]" x-data="{ editing: null }">
        <div class="admin-card overflow-hidden">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.name') }}</th>
                        <th>{{ __('admin.products') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th class="text-end">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $category)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 shrink-0 overflow-hidden rounded bg-stone-100">
                                        @if($category->image)
                                            <img src="{{ media_url($category->image) }}" alt="" class="h-full w-full object-cover">
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-medium">{{ $category->name }}</p>
                                        <p class="text-xs text-stone-500">/category/{{ $category->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $category->products_count }}</td>
                            <td>
                                <x-admin.status-pill :label="$category->is_active ? __('admin.published') : __('admin.hidden')" :color="$category->is_active ? 'emerald' : 'stone'" />
                            </td>
                            <td class="text-end">
                                <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100"
                                        @click="editing = {{ $category->id }}" title="{{ __('admin.edit') }}">
                                    <x-icon name="edit" :size="16" />
                                </button>
                            </td>
                        </tr>
                        @foreach($category->children as $child)
                            <tr class="bg-stone-50/60">
                                <td>
                                    <div class="flex items-center gap-3 ps-6">
                                        <span class="text-stone-300">↳</span>
                                        <div>
                                            <p class="font-medium">{{ $child->name }}</p>
                                            <p class="text-xs text-stone-500">/category/{{ $child->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $child->products_count }}</td>
                                <td>
                                    <x-admin.status-pill :label="$child->is_active ? __('admin.published') : __('admin.hidden')" :color="$child->is_active ? 'emerald' : 'stone'" />
                                </td>
                                <td class="text-end">
                                    <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100"
                                            @click="editing = {{ $child->id }}" title="{{ __('admin.edit') }}">
                                        <x-icon name="edit" :size="16" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            @foreach($categories->flatMap(fn ($c) => collect([$c])->merge($c->children)) as $category)
                <div x-show="editing === {{ $category->id }}" x-cloak class="border-t border-stone-200 bg-stone-50 p-5">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <div>
                            <label class="admin-label">{{ __('admin.name') }}</label>
                            <input name="name" required class="admin-input" value="{{ $category->name }}">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.name') }} (العربية)</label>
                            <input name="translations[ar][name]" dir="rtl" class="admin-input" value="{{ $category->translations['ar']['name'] ?? '' }}">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.slug') }}</label>
                            <input name="slug" required class="admin-input" value="{{ $category->slug }}">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.parent') }}</label>
                            <select name="parent_id" class="admin-input">
                                <option value="">{{ __('admin.none') }}</option>
                                @foreach($parents as $parent)
                                    @continue($parent->id === $category->id)
                                    <option value="{{ $parent->id }}" @selected($category->parent_id === $parent->id)>{{ $parent->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.position') }}</label>
                            <input type="number" name="position" class="admin-input" value="{{ $category->position }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="admin-label">{{ __('admin.description') }}</label>
                            <textarea name="description" rows="2" class="admin-input">{{ $category->description }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.image') }}</label>
                            <input type="file" name="image" accept="image/*" class="admin-input">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.banner') }}</label>
                            <input type="file" name="banner" accept="image/*" class="admin-input">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.meta_title') }}</label>
                            <input name="meta_title" class="admin-input" value="{{ $category->meta_title }}">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.meta_description') }}</label>
                            <input name="meta_description" class="admin-input" value="{{ $category->meta_description }}">
                        </div>
                        <label class="flex items-center gap-2 text-sm sm:col-span-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-stone-300">
                            {{ __('admin.visible_on_site') }}
                        </label>
                        <div class="flex gap-2 sm:col-span-2">
                            <button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button>
                            <button type="button" class="admin-btn-secondary" @click="editing = null">{{ __('admin.cancel') }}</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.move_to_trash') }}</button>
                    </form>
                </div>
            @endforeach
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_category') }}</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="admin-label" for="name">{{ __('admin.name') }}</label>
                    <input id="name" name="name" required class="admin-input" value="{{ old('name') }}">
                </div>
                <div>
                    <label class="admin-label" for="ar_name">{{ __('admin.name') }} (العربية)</label>
                    <input id="ar_name" name="translations[ar][name]" dir="rtl" class="admin-input" value="{{ old('translations.ar.name') }}">
                </div>
                <div>
                    <label class="admin-label" for="parent_id">{{ __('admin.parent') }}</label>
                    <select id="parent_id" name="parent_id" class="admin-input">
                        <option value="">{{ __('admin.none') }}</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="image">{{ __('admin.image') }}</label>
                    <input id="image" type="file" name="image" accept="image/*" class="admin-input">
                </div>
                <div>
                    <label class="admin-label" for="description">{{ __('admin.description') }}</label>
                    <textarea id="description" name="description" rows="2" class="admin-input">{{ old('description') }}</textarea>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-stone-300">
                    {{ __('admin.visible_on_site') }}
                </label>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_category') }}</button>
            </form>
        </div>
    </div>
@endsection
