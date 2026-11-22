@extends('store.auth.partials.layout')

@section('auth')
    <h1 class="font-heading text-3xl">{{ __('auth.create_account') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('auth.register_hint') }}</p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-4">
        @csrf
        <div>
            <label class="field-label" for="name">{{ __('auth.name') }}</label>
            <input id="name" name="name" required autofocus autocomplete="name" class="field-input" value="{{ old('name') }}">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="email">{{ __('auth.email') }}</label>
            <input id="email" type="email" name="email" required autocomplete="email" class="field-input" value="{{ old('email') }}">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="phone">{{ __('auth.phone') }}</label>
            <input id="phone" name="phone" autocomplete="tel" class="field-input" value="{{ old('phone') }}">
        </div>
        <div>
            <label class="field-label" for="password">{{ __('auth.password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="field-input">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field-input">
        </div>
        <button type="submit" class="btn-primary w-full">{{ __('auth.create_account') }}</button>
    </form>

    <p class="mt-6 text-sm text-muted">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}" class="font-medium text-ink underline underline-offset-4">{{ __('auth.sign_in') }}</a>
    </p>
@endsection
