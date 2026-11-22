<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('pages.maintenance_title') }} — {{ setting('site.name') }}</title>
    <link href="{{ app(\App\Services\ThemeService::class)->googleFontsUrl() }}" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>{!! theme_css() !!}</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas px-6">
    <div class="max-w-md text-center">
        <p class="font-heading text-3xl tracking-[0.18em] uppercase">{{ setting('site.name') }}</p>
        <h1 class="mt-8 font-heading text-4xl">{{ __('pages.maintenance_title') }}</h1>
        <p class="mt-4 text-sm leading-relaxed text-muted">
            {{ setting('maintenance.message') }}
        </p>
        @if(setting('site.email'))
            <p class="mt-8 text-sm text-muted">
                {{ __('pages.email_us') }}:
                <a href="mailto:{{ setting('site.email') }}" class="underline underline-offset-4">{{ setting('site.email') }}</a>
            </p>
        @endif
    </div>
</body>
</html>
