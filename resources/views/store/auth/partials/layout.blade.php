@extends('layouts.store')

@section('content')
    <div class="container-page py-12 md:py-20">
        <div class="mx-auto grid max-w-5xl overflow-hidden rounded-brand border border-line lg:grid-cols-2">
            <div class="hidden bg-canvas p-10 lg:flex lg:flex-col lg:justify-between">
                <p class="font-heading text-2xl tracking-[0.16em] uppercase">{{ setting('site.name') }}</p>
                <div>
                    <p class="eyebrow">{{ __('homepage.our_story') }}</p>
                    <p class="mt-4 font-heading text-3xl leading-tight">{{ setting('site.tagline') }}</p>
                    <ul class="mt-8 space-y-3 text-sm text-muted">
                        <li class="flex gap-2"><x-icon name="truck" :size="17" /> {{ __('pages.trust_shipping') }}</li>
                        <li class="flex gap-2"><x-icon name="refresh" :size="17" /> {{ __('pages.trust_returns') }}</li>
                        <li class="flex gap-2"><x-icon name="shield" :size="17" /> {{ __('pages.trust_secure') }}</li>
                    </ul>
                </div>
                <p class="text-xs text-muted">{{ __('pages.trust_support') }}</p>
            </div>

            <div class="bg-surface p-8 md:p-12">
                @yield('auth')
            </div>
        </div>
    </div>
@endsection
