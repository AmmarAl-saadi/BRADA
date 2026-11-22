<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>403 — {{ setting('site.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! theme_css() !!}</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas px-6 text-ink">
    <div class="max-w-md text-center">
        <p class="eyebrow">403</p>
        <h1 class="mt-3 font-heading text-4xl">{{ $message ?? __('pages.forbidden_title') }}</h1>
        <p class="mt-4 text-sm text-muted">{{ __('pages.forbidden_text') }}</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary">{{ __('pages.back_home') }}</a>
            <a href="{{ route('store.shop') }}" class="btn-outline">{{ __('shop.title') }}</a>
        </div>
    </div>
</body>
</html>
