@extends('store.auth.partials.layout')

@section('auth')
    <h1 class="font-heading text-3xl">{{ __('auth.reset_password') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="field-label" for="email">{{ __('auth.email') }}</label>
            <input id="email" type="email" name="email" required class="field-input" value="{{ old('email', $email) }}">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="password">{{ __('auth.new_password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="field-input">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required class="field-input">
        </div>
        <button type="submit" class="btn-primary w-full">{{ __('auth.update_password') }}</button>
    </form>
@endsection
