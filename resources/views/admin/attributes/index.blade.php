@extends('layouts.admin')

@section('title', __('admin.sidebar.attributes'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.attributes')" :description="__('admin.attributes_intro')" />

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Colours --}}
        <div class="admin-card p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.colours') }}</h2>

            <div class="mt-4 flex flex-wrap gap-3">
                @foreach($colors as $color)
                    <div class="flex items-center gap-2 rounded-full border border-stone-200 py-1 ps-1 pe-3" x-data="{ edit: false }">
                        <span class="h-6 w-6 rounded-full border border-stone-200" style="background-color: {{ $color->hex }}"></span>
                        <span class="text-sm">{{ $color->name }}</span>
                        <button type="button" @click="edit = !edit" class="text-stone-400 hover:text-stone-700" aria-label="{{ __('admin.edit') }}">
                            <x-icon name="edit" :size="13" />
                        </button>

                        <div x-show="edit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-900/40 p-4" @click.self="edit = false">
                            <form method="POST" action="{{ route('admin.attributes.colors.update', $color) }}" class="w-72 space-y-3 rounded-xl bg-white p-5">
                                @csrf @method('PUT')
                                <div>
                                    <label class="admin-label">{{ __('admin.name') }}</label>
                                    <input name="name" required class="admin-input" value="{{ $color->name }}">
                                </div>
                                <div>
                                    <label class="admin-label">{{ __('admin.colour') }}</label>
                                    <input type="color" name="hex" class="h-10 w-full rounded border border-stone-300" value="{{ $color->hex }}">
                                </div>
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($color->is_active) class="rounded border-stone-300">
                                    {{ __('admin.active') }}
                                </label>
                                <div class="flex gap-2">
                                    <button type="submit" class="admin-btn-primary btn-sm flex-1">{{ __('admin.save') }}</button>
                                    <button type="button" @click="edit = false" class="admin-btn-secondary btn-sm">{{ __('admin.cancel') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('admin.attributes.colors.store') }}" class="mt-5 flex flex-wrap items-end gap-2 border-t border-stone-200 pt-5">
                @csrf
                <div class="flex-1">
                    <label class="admin-label" for="color_name">{{ __('admin.name') }}</label>
                    <input id="color_name" name="name" required class="admin-input" placeholder="Sand">
                </div>
                <div>
                    <label class="admin-label" for="hex">{{ __('admin.colour') }}</label>
                    <input id="hex" type="color" name="hex" value="#c2b280" class="h-10 w-16 rounded border border-stone-300">
                </div>
                <button type="submit" class="admin-btn-secondary">{{ __('admin.add') }}</button>
            </form>
        </div>

        {{-- Sizes --}}
        <div class="admin-card p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.sizes') }}</h2>

            @foreach($groups as $group)
                <div class="mt-4 rounded-lg border border-stone-200 p-4">
                    <div class="flex items-center justify-between">
                        <p class="font-medium">{{ $group->name }}</p>
                        <form method="POST" action="{{ route('admin.attributes.groups.destroy', $group) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                        </form>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach($group->sizes as $size)
                            <span class="chip">{{ $size->name }}</span>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('admin.attributes.sizes.store') }}" class="mt-3 flex gap-2">
                        @csrf
                        <input type="hidden" name="size_group_id" value="{{ $group->id }}">
                        <input name="name" required class="admin-input" placeholder="{{ __('admin.size_name') }}">
                        <button type="submit" class="admin-btn-secondary btn-sm">{{ __('admin.add') }}</button>
                    </form>

                    @if($group->sizes->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            @foreach($group->sizes as $size)
                                <form method="POST" action="{{ route('admin.attributes.sizes.destroy', $size) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-stone-500 underline hover:text-red-600">{{ __('admin.delete') }} {{ $size->name }}</button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            <form method="POST" action="{{ route('admin.attributes.groups.store') }}" class="mt-5 flex gap-2 border-t border-stone-200 pt-5">
                @csrf
                <input name="name" required class="admin-input" placeholder="{{ __('admin.size_group_name') }}">
                <button type="submit" class="admin-btn-secondary">{{ __('admin.add_group') }}</button>
            </form>
        </div>
    </div>
@endsection
