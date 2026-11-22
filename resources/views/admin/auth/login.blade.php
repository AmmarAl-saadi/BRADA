<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.sign_in') }} — {{ setting('site.name') }}</title>
    <meta name="robots" content="noindex">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-100 px-4">
    <div class="w-full max-w-sm">
        <div class="text-center">
            <p class="font-heading text-3xl tracking-[0.18em] uppercase text-stone-900">{{ setting('site.name') }}</p>
            <p class="mt-2 text-xs uppercase tracking-[0.2em] text-stone-500">{{ __('admin.portal') }}</p>
        </div>

        <div class="mt-8 rounded-xl border border-stone-200 bg-white p-7 shadow-sm">
            <h1 class="text-lg font-semibold">{{ __('admin.sign_in') }}</h1>
            <p class="mt-1 text-sm text-stone-500">{{ __('admin.sign_in_hint') }}</p>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.attempt') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="admin-label" for="email">{{ __('admin.email') }}</label>
                    <input id="email" type="email" name="email" required autofocus autocomplete="email"
                           class="admin-input" value="{{ old('email') }}">
                </div>
                <div>
                    <label class="admin-label" for="password">{{ __('admin.password') }}</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="admin-input">
                </div>
                <label class="flex items-center gap-2 text-sm text-stone-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                    {{ __('admin.remember') }}
                </label>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.sign_in') }}</button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-stone-500">
            <a href="{{ route('home') }}" class="underline underline-offset-4">{{ __('admin.view_site') }}</a>
        </p>
    </div>
</body>
</html>
