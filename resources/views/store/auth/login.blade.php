@extends('store.auth.partials.layout')

@section('auth')
    <h1 class="font-heading text-3xl">{{ __('auth.sign_in') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('auth.sign_in_hint') }}</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-4">
        @csrf
        <div>
            <label class="field-label" for="email">{{ __('auth.email') }}</label>
            <input id="email" type="email" name="email" required autofocus autocomplete="email" class="field-input" value="{{ old('email') }}">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label class="field-label" for="password">{{ __('auth.password') }}</label>
                <a href="{{ route('password.request') }}" class="text-xs text-muted underline underline-offset-4 hover:text-ink">{{ __('auth.forgot') }}</a>
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="field-input">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-muted">
            <input type="checkbox" name="remember" value="1" class="rounded border-line text-primary focus:ring-primary">
            {{ __('auth.remember') }}
        </label>
        <button type="submit" class="btn-primary w-full">{{ __('auth.sign_in') }}</button>
    </form>

    <p class="mt-6 text-sm text-muted">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}" class="font-medium text-ink underline underline-offset-4">{{ __('auth.create_account') }}</a>
    </p>
@endsection
