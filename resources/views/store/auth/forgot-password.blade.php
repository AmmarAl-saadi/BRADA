@extends('store.auth.partials.layout')

@section('auth')
    <h1 class="font-heading text-3xl">{{ __('auth.reset_password') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('auth.reset_hint') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-4">
        @csrf
        <div>
            <label class="field-label" for="email">{{ __('auth.email') }}</label>
            <input id="email" type="email" name="email" required autofocus class="field-input" value="{{ old('email') }}">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary w-full">{{ __('auth.send_link') }}</button>
    </form>

    <p class="mt-6 text-sm text-muted">
        <a href="{{ route('login') }}" class="underline underline-offset-4">{{ __('auth.back_to_store') }}</a>
    </p>
@endsection
