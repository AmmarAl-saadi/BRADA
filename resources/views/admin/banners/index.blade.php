@extends('layouts.admin')

@section('title', __('admin.sidebar.banners'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.banners')" :description="__('admin.banners_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]" x-data="{ editing: null }">
        <div class="space-y-4">
            @forelse($banners as $banner)
                <div class="admin-card overflow-hidden">
                    <div class="flex flex-wrap items-center gap-4 p-4">
                        <div class="h-20 w-32 shrink-0 overflow-hidden rounded bg-stone-100">
                            @if($banner->image_desktop)
                                <img src="{{ media_url($banner->image_desktop) }}" alt="" class="h-full w-full object-cover">
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $banner->title }}</p>
                            <p class="text-xs text-stone-500">{{ ucfirst(str_replace('_', ' ', $banner->placement)) }} · {{ $banner->link }}</p>
                            <p class="mt-1 text-xs text-stone-400">
                                {{ $banner->starts_at?->format('d M Y') ?? '—' }} → {{ $banner->ends_at?->format('d M Y') ?? '—' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-admin.status-pill :label="$banner->is_active ? __('admin.active') : __('admin.inactive')" :color="$banner->is_active ? 'emerald' : 'stone'" />
                            <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" @click="editing = {{ $banner->id }}">
                                <x-icon name="edit" :size="16" />
                            </button>
                        </div>
                    </div>

                    <div x-show="editing === {{ $banner->id }}" x-cloak class="border-t border-stone-200 bg-stone-50 p-4">
                        <form method="POST" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <div><label class="admin-label">{{ __('admin.title') }}</label><input name="title" required class="admin-input" value="{{ $banner->title }}"></div>
                            <div><label class="admin-label">{{ __('admin.subtitle') }}</label><input name="subtitle" class="admin-input" value="{{ $banner->subtitle }}"></div>
                            <div><label class="admin-label">{{ __('settings.fields.arabic_title') }}</label><input name="translations[ar][title]" dir="rtl" class="admin-input" value="{{ $banner->translation('ar', 'title') }}"></div>
                            <div><label class="admin-label">{{ __('settings.fields.arabic_subtitle') }}</label><input name="translations[ar][subtitle]" dir="rtl" class="admin-input" value="{{ $banner->translation('ar', 'subtitle') }}"></div>
                            <div><label class="admin-label">{{ __('admin.link') }}</label><input name="link" class="admin-input" value="{{ $banner->link }}"></div>
                            <div><label class="admin-label">{{ __('admin.button_label') }}</label><input name="button_text" class="admin-input" value="{{ $banner->button_text }}"></div>
                            <div><label class="admin-label">{{ __('settings.fields.arabic_button_label') }}</label><input name="translations[ar][button_text]" dir="rtl" class="admin-input" value="{{ $banner->translation('ar', 'button_text') }}"></div>
                            <div>
                                <label class="admin-label">{{ __('admin.placement') }}</label>
                                <select name="placement" class="admin-input">
                                    @foreach(['home_hero' => __('admin.hero'), 'home_promo' => __('admin.promo'), 'popup' => __('admin.popup')] as $value => $label)
                                        <option value="{{ $value }}" @selected($banner->placement === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="admin-label">{{ __('admin.position') }}</label><input type="number" name="position" class="admin-input" value="{{ $banner->position }}"></div>
                            <div>
                                <label class="admin-label">{{ __('admin.desktop_image') }}</label>
                                <input type="file" name="image_desktop" accept="image/*" class="admin-input">
                            </div>
                            <div>
                                <label class="admin-label">{{ __('admin.mobile_image') }}</label>
                                <input type="file" name="image_mobile" accept="image/*" class="admin-input">
                            </div>
                            <p class="text-xs text-stone-500 sm:col-span-2">{{ __('admin.banner_size_hint') }}</p>
                            <div><label class="admin-label">{{ __('admin.starts_at') }}</label><input type="datetime-local" name="starts_at" class="admin-input" value="{{ $banner->starts_at?->format('Y-m-d\TH:i') }}"></div>
                            <div><label class="admin-label">{{ __('admin.ends_at') }}</label><input type="datetime-local" name="ends_at" class="admin-input" value="{{ $banner->ends_at?->format('Y-m-d\TH:i') }}"></div>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($banner->is_active) class="rounded border-stone-300">
                                {{ __('admin.visible_on_site') }}
                            </label>
                            <div class="sm:col-span-2"><button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button></div>
                        </form>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <x-admin.empty :title="__('admin.no_results')" :text="__('admin.banners_intro')" />
            @endforelse
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_banner') }}</h2>
            <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div><label class="admin-label" for="title">{{ __('admin.title') }}</label><input id="title" name="title" required class="admin-input" value="{{ old('title') }}"></div>
                <div><label class="admin-label" for="subtitle">{{ __('admin.subtitle') }}</label><input id="subtitle" name="subtitle" class="admin-input" value="{{ old('subtitle') }}"></div>
                <div><label class="admin-label" for="title_ar">{{ __('settings.fields.arabic_title') }}</label><input id="title_ar" name="translations[ar][title]" dir="rtl" class="admin-input" value="{{ old('translations.ar.title') }}"></div>
                <div><label class="admin-label" for="subtitle_ar">{{ __('settings.fields.arabic_subtitle') }}</label><input id="subtitle_ar" name="translations[ar][subtitle]" dir="rtl" class="admin-input" value="{{ old('translations.ar.subtitle') }}"></div>
                <div>
                    <label class="admin-label" for="placement">{{ __('admin.placement') }}</label>
                    <select id="placement" name="placement" class="admin-input">
                        <option value="home_hero">{{ __('admin.hero') }}</option>
                        <option value="home_promo">{{ __('admin.promo') }}</option>
                        <option value="popup">{{ __('admin.popup') }}</option>
                    </select>
                </div>
                <div><label class="admin-label" for="link">{{ __('admin.link') }}</label><input id="link" name="link" class="admin-input" value="{{ old('link') }}"></div>
                <div><label class="admin-label" for="button_text">{{ __('admin.button_label') }}</label><input id="button_text" name="button_text" class="admin-input" value="{{ old('button_text') }}"></div>
                <div><label class="admin-label" for="button_text_ar">{{ __('settings.fields.arabic_button_label') }}</label><input id="button_text_ar" name="translations[ar][button_text]" dir="rtl" class="admin-input" value="{{ old('translations.ar.button_text') }}"></div>
                <div><label class="admin-label" for="image_desktop">{{ __('admin.desktop_image') }}</label><input id="image_desktop" type="file" name="image_desktop" accept="image/*" class="admin-input"></div>
                <div><label class="admin-label" for="image_mobile">{{ __('admin.mobile_image') }}</label><input id="image_mobile" type="file" name="image_mobile" accept="image/*" class="admin-input"></div>
                <p class="text-xs text-stone-500">{{ __('admin.banner_size_hint') }}</p>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-stone-300">
                    {{ __('admin.active') }}
                </label>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_banner') }}</button>
            </form>
        </div>
    </div>
@endsection
