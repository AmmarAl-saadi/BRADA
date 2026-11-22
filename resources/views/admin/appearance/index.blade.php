@extends('layouts.admin')

@section('title', __('admin.sidebar.appearance'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.appearance')" :description="__('admin.appearance_intro')">
        <a href="{{ route('home') }}" target="_blank" class="admin-btn-secondary">
            <x-icon name="external" :size="15" /> {{ __('admin.preview') }}
        </a>
    </x-admin.page-header>

    @if($hasDraft)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p>{{ __('admin.draft_pending') }}</p>
            <form method="POST" action="{{ route('admin.appearance.publish') }}">
                @csrf
                <button type="submit" class="admin-btn bg-amber-900 text-white hover:bg-amber-800">{{ __('admin.publish_changes') }}</button>
            </form>
        </div>
    @elseif($publishedAt)
        <p class="mb-5 text-xs text-stone-500">{{ __('admin.last_published') }}: {{ \Illuminate\Support\Carbon::parse($publishedAt)->diffForHumans() }}</p>
    @endif

    <form method="POST" action="{{ route('admin.appearance.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <div class="admin-card space-y-4 p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.brand_identity') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="admin-label" for="site_name">{{ __('settings.fields.site_name') }}</label>
                        <input id="site_name" name="site_name" required class="admin-input" value="{{ old('site_name', $site['name'] ?? setting('site.name')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="tagline">{{ __('settings.fields.tagline') }}</label>
                        <input id="tagline" name="tagline" class="admin-input" value="{{ old('tagline', $site['tagline'] ?? setting('site.tagline')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="logo">{{ __('admin.logo_light') }}</label>
                        <input id="logo" type="file" name="logo" accept="image/*" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label" for="logo_dark">{{ __('admin.logo_dark') }}</label>
                        <input id="logo_dark" type="file" name="logo_dark" accept="image/*" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label" for="favicon">{{ __('admin.favicon') }}</label>
                        <input id="favicon" type="file" name="favicon" accept="image/*" class="admin-input">
                    </div>
                </div>
            </div>

            <div class="admin-card p-6" x-data="{ colors: @js($values) }">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.colours') }}</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach($colors as $key => $label)
                        <div class="flex items-center gap-3 rounded-lg border border-stone-200 p-3">
                            <input type="color" name="{{ $key }}" x-model="colors.{{ $key }}"
                                   class="h-10 w-12 cursor-pointer rounded border-0 bg-transparent p-0" value="{{ $values[$key] ?? '#000000' }}">
                            <div class="min-w-0 flex-1">
                                <label class="block text-xs font-medium text-stone-700">{{ $label }}</label>
                                <input type="text" x-model="colors.{{ $key }}" class="mt-0.5 w-full border-0 bg-transparent p-0 font-mono text-xs text-stone-500 focus:ring-0">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="admin-label" for="radius">{{ __('admin.corner_style') }}</label>
                        <select id="radius" name="radius" class="admin-input">
                            @foreach(['0px' => __('admin.square'), '2px' => __('admin.subtle'), '6px' => __('admin.soft'), '14px' => __('admin.round')] as $value => $label)
                                <option value="{{ $value }}" @selected(($values['radius'] ?? '2px') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="admin-label" for="button_style">{{ __('admin.button_style') }}</label>
                        <select id="button_style" name="button_style" class="admin-input">
                            <option value="square" @selected(($values['button_style'] ?? 'square') === 'square')>{{ __('admin.square') }}</option>
                            <option value="rounded" @selected(($values['button_style'] ?? '') === 'rounded')>{{ __('admin.rounded') }}</option>
                            <option value="pill" @selected(($values['button_style'] ?? '') === 'pill')>{{ __('admin.pill') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-label" for="header_layout">{{ __('admin.header_layout') }}</label>
                        <select id="header_layout" name="header_layout" class="admin-input">
                            <option value="left" @selected(($values['header_layout'] ?? 'left') === 'left')>{{ __('admin.logo_left') }}</option>
                            <option value="center" @selected(($values['header_layout'] ?? '') === 'center')>{{ __('admin.logo_center') }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="admin-card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.typography') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="admin-label" for="font_heading">{{ __('admin.heading_font') }}</label>
                        <select id="font_heading" name="font_heading" class="admin-input">
                            @foreach($fonts as $font => $label)
                                <option value="{{ $font }}" @selected(($values['font_heading'] ?? 'Playfair Display') === $font)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="admin-label" for="font_body">{{ __('admin.body_font') }}</label>
                        <select id="font_body" name="font_body" class="admin-input">
                            @foreach($fonts as $font => $label)
                                <option value="{{ $font }}" @selected(($values['font_body'] ?? 'Inter') === $font)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="admin-card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.theme_presets') }}</h2>
                <div class="mt-4 space-y-2">
                    @foreach($presets as $key => $preset)
                        <div class="flex items-center gap-3 rounded-lg border border-stone-200 p-3">
                            <div class="flex gap-1">
                                @foreach(['primary', 'secondary', 'accent', 'bg'] as $token)
                                    <span class="h-5 w-5 rounded-full border border-stone-200" style="background-color: {{ $preset['values'][$token] }}"></span>
                                @endforeach
                            </div>
                            <span class="flex-1 text-sm">{{ $preset['label'] }}</span>
                            <button type="submit" form="preset-{{ $key }}" class="text-xs font-medium text-stone-600 underline">{{ __('admin.use') }}</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="admin-card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.live_preview') }}</h2>
                <div class="mt-4 rounded-lg border border-stone-200 p-4" style="background-color: {{ $values['bg'] ?? '#fff' }}; color: {{ $values['text'] ?? '#111' }}">
                    <p style="font-family: '{{ $values['font_heading'] ?? 'Playfair Display' }}', serif; font-size: 1.4rem">{{ setting('site.name') }}</p>
                    <p style="color: {{ $values['muted'] ?? '#777' }}; font-size: 0.8rem" class="mt-1">{{ setting('site.tagline') }}</p>
                    <div class="mt-3 flex gap-2">
                        <span class="inline-block px-3 py-1.5 text-xs" style="background-color: {{ $values['primary'] ?? '#111' }}; color: {{ $values['primary_fg'] ?? '#fff' }}; border-radius: {{ $values['button_style'] ?? '' === 'pill' ? '999px' : ($values['radius'] ?? '2px') }}">{{ __('product.add_to_bag') }}</span>
                        <span class="inline-block px-3 py-1.5 text-xs" style="background-color: {{ $values['accent'] ?? '#b45309' }}; color: {{ $values['accent_fg'] ?? '#fff' }}; border-radius: {{ $values['radius'] ?? '2px' }}">{{ __('shop.sale') }}</span>
                    </div>
                </div>
            </div>

            <div class="admin-card space-y-3 p-6">
                <button type="submit" name="action" value="draft" class="admin-btn-primary w-full">{{ __('admin.save_draft') }}</button>
                <p class="text-xs text-stone-500">{{ __('admin.draft_explained') }}</p>
            </div>
        </div>
    </form>

    <div class="mt-4 flex flex-wrap gap-2">
        <form method="POST" action="{{ route('admin.appearance.publish') }}">
            @csrf
            <button type="submit" class="admin-btn-primary">{{ __('admin.publish_changes') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.appearance.reset') }}" data-confirm="{{ __('admin.confirm_reset') }}">
            @csrf
            <button type="submit" class="admin-btn-secondary">{{ __('admin.reset_defaults') }}</button>
        </form>
    </div>

    @foreach($presets as $key => $preset)
        <form method="POST" action="{{ route('admin.appearance.preset') }}" id="preset-{{ $key }}" class="hidden">
            @csrf
            <input type="hidden" name="preset" value="{{ $key }}">
        </form>
    @endforeach
@endsection
