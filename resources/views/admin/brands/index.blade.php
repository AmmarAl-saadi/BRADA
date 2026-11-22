@extends('layouts.admin')

@section('title', __('admin.sidebar.brands'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.brands')" :description="__('admin.brands_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]" x-data="{ editing: null }">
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
                    @forelse($brands as $brand)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center overflow-hidden rounded bg-stone-100 text-xs">
                                        @if($brand->logo)
                                            <img src="{{ media_url($brand->logo) }}" alt="" class="h-full w-full object-cover">
                                        @else
                                            {{ strtoupper(substr($brand->name, 0, 2)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-medium">{{ $brand->name }}</p>
                                        <p class="text-xs text-stone-500">{{ $brand->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $brand->products_count }}</td>
                            <td><x-admin.status-pill :label="$brand->is_active ? __('admin.published') : __('admin.hidden')" :color="$brand->is_active ? 'emerald' : 'stone'" /></td>
                            <td class="text-end">
                                <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" @click="editing = {{ $brand->id }}">
                                    <x-icon name="edit" :size="16" />
                                </button>
                            </td>
                        </tr>
                        <tr x-show="editing === {{ $brand->id }}" x-cloak>
                            <td colspan="4" class="bg-stone-50">
                                <form method="POST" action="{{ route('admin.brands.update', $brand) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-3">
                                    @csrf @method('PUT')
                                    <input name="name" required class="admin-input" value="{{ $brand->name }}">
                                    <input name="slug" class="admin-input" value="{{ $brand->slug }}" placeholder="slug">
                                    <input type="file" name="logo" accept="image/*" class="admin-input">
                                    <input name="description" class="admin-input sm:col-span-2" value="{{ $brand->description }}" placeholder="{{ __('admin.description') }}">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" value="1" @checked($brand->is_active) class="rounded border-stone-300">
                                        {{ __('admin.visible_on_site') }}
                                    </label>
                                    <div class="flex gap-2 sm:col-span-3">
                                        <button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.no_results_hint')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_brand') }}</h2>
            <form method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="admin-label" for="name">{{ __('admin.name') }}</label>
                    <input id="name" name="name" required class="admin-input" value="{{ old('name') }}">
                </div>
                <div>
                    <label class="admin-label" for="logo">{{ __('admin.logo') }}</label>
                    <input id="logo" type="file" name="logo" accept="image/*" class="admin-input">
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
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_brand') }}</button>
            </form>
        </div>
    </div>
@endsection
