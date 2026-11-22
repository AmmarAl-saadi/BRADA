@extends('layouts.admin')

@section('title', __('setup.title'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">{{ setting('site.name') }}</p>
            <h1 class="mt-2 font-heading text-3xl">{{ __('setup.title') }}</h1>
            <p class="mt-2 text-sm text-stone-500">{{ __('setup.intro') }}</p>
        </div>

        <form method="POST" action="{{ route('admin.setup.store') }}" class="mt-8 space-y-6">
            @csrf

            <section class="admin-card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('setup.store_details') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="admin-label" for="site_name">{{ __('settings.fields.site_name') }}</label>
                        <input id="site_name" name="site_name" required class="admin-input" value="{{ old('site_name', setting('site.name')) }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="admin-label" for="tagline">{{ __('settings.fields.tagline') }}</label>
                        <input id="tagline" name="tagline" class="admin-input" value="{{ old('tagline', setting('site.tagline')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="email">{{ __('settings.fields.store_email') }}</label>
                        <input id="email" type="email" name="email" class="admin-input" value="{{ old('email', setting('site.email')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="phone">{{ __('settings.fields.phone') }}</label>
                        <input id="phone" name="phone" class="admin-input" value="{{ old('phone', setting('site.phone')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="currency_code">{{ __('settings.fields.currency_code') }}</label>
                        <input id="currency_code" name="currency_code" required class="admin-input" value="{{ old('currency_code', setting('currency.code')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="currency_symbol">{{ __('settings.fields.currency_symbol') }}</label>
                        <input id="currency_symbol" name="currency_symbol" required class="admin-input" value="{{ old('currency_symbol', setting('currency.symbol')) }}">
                    </div>
                </div>
            </section>

            <section class="admin-card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('setup.look_and_feel') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="admin-label" for="primary">{{ __('settings.fields.primary') ?? 'Primary colour' }}</label>
                        <input id="primary" type="color" name="primary" class="h-11 w-full rounded-lg border border-stone-300" value="{{ old('primary', setting('branding.primary', '#1c1917')) }}">
                    </div>
                    <div>
                        <label class="admin-label" for="accent">{{ __('settings.fields.accent') ?? 'Accent colour' }}</label>
                        <input id="accent" type="color" name="accent" class="h-11 w-full rounded-lg border border-stone-300" value="{{ old('accent', setting('branding.accent', '#b45309')) }}">
                    </div>
                </div>
                <p class="mt-3 text-xs text-stone-500">{{ __('admin.appearance_draft_saved') }}</p>
            </section>

            <section class="admin-card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('setup.first_items') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="admin-label" for="category_name">{{ __('admin.sidebar.categories') }}</label>
                        <input id="category_name" name="category_name" class="admin-input" value="{{ old('category_name', 'New arrivals') }}">
                    </div>
                    <div>
                        <label class="admin-label" for="product_name">{{ __('admin.sidebar.products') }}</label>
                        <input id="product_name" name="product_name" class="admin-input" value="{{ old('product_name') }}">
                    </div>
                    <div>
                        <label class="admin-label" for="product_price">{{ __('cart.price') ?? 'Price' }}</label>
                        <input id="product_price" type="number" step="0.001" min="0" name="product_price" class="admin-input" value="{{ old('product_price') }}">
                    </div>
                </div>
            </section>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="admin-btn-secondary">{{ __('setup.skip') }}</a>
                <button type="submit" class="admin-btn-primary">{{ __('setup.finish') }}</button>
            </div>
        </form>
    </div>
@endsection
