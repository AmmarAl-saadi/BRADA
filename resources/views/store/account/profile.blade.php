@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <h1 class="font-heading text-4xl">{{ __('account.profile') }}</h1>

        <div class="mt-8 grid gap-10 lg:grid-cols-[240px_1fr]">
            @include('store.account.partials.nav')

            <div class="grid gap-8 lg:grid-cols-2">
                <form method="POST" action="{{ route('account.profile.update') }}" class="rounded-brand border border-line p-6">
                    @csrf @method('PATCH')
                    <h2 class="font-heading text-xl">{{ __('account.profile') }}</h2>
                    <div class="mt-5 space-y-4">
                        <div>
                            <label class="field-label" for="name">{{ __('auth.name') }}</label>
                            <input id="name" name="name" required class="field-input" value="{{ old('name', $user->name) }}">
                            @error('name')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="email">{{ __('auth.email') }}</label>
                            <input id="email" type="email" name="email" required class="field-input" value="{{ old('email', $user->email) }}">
                            @error('email')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="phone">{{ __('auth.phone') }}</label>
                            <input id="phone" name="phone" class="field-input" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div>
                            <label class="field-label" for="locale">{{ __('account.language') }}</label>
                            <select id="locale" name="locale" class="field-input">
                                @foreach(config('store.locales') as $code => $locale)
                                    <option value="{{ $code }}" @selected(($user->locale ?? 'en') === $code)>{{ $locale['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary mt-5">{{ __('admin.save') }}</button>
                </form>

                <form method="POST" action="{{ route('account.password.update') }}" class="rounded-brand border border-line p-6">
                    @csrf @method('PATCH')
                    <h2 class="font-heading text-xl">{{ __('account.change_password') }}</h2>
                    <div class="mt-5 space-y-4">
                        <div>
                            <label class="field-label" for="current_password">{{ __('account.current_password') }}</label>
                            <input id="current_password" type="password" name="current_password" required class="field-input">
                            @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="password">{{ __('account.new_password') }}</label>
                            <input id="password" type="password" name="password" required class="field-input">
                            @error('password')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="password_confirmation">{{ __('account.confirm_password') }}</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required class="field-input">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary mt-5">{{ __('account.change_password') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
