@extends('layouts.store')

@section('content')
    <div class="container-page py-12 md:py-20">
        <div class="grid gap-12 lg:grid-cols-2">
            <div>
                <p class="eyebrow">{{ __('pages.concierge_eyebrow') }}</p>
                <h1 class="mt-3 font-heading text-4xl md:text-5xl">{{ __('pages.contact_title') }}</h1>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-muted">{{ __('pages.contact_intro') }}</p>

                <dl class="mt-8 space-y-4 text-sm">
                    @if(setting('site.address'))
                        <div class="flex gap-3"><x-icon name="pin" :size="18" class="mt-0.5 text-muted" /><div><dt class="font-medium">{{ __('pages.visit_us') }}</dt><dd class="text-muted">{{ setting('site.address') }}</dd></div></div>
                    @endif
                    <div class="flex gap-3"><x-icon name="clock" :size="18" class="mt-0.5 text-muted" /><div><dt class="font-medium">{{ __('pages.hours_title') }}</dt><dd class="text-muted">{{ __('pages.hours_value') }}</dd></div></div>
                    @if(setting('site.phone'))
                        <div class="flex gap-3"><x-icon name="phone" :size="18" class="mt-0.5 text-muted" /><div><dt class="font-medium">{{ __('pages.call_us') }}</dt><dd class="text-muted"><a href="tel:{{ preg_replace('/\s+/', '', setting('site.phone')) }}" dir="ltr" class="hover:text-ink">{{ setting('site.phone') }}</a></dd></div></div>
                    @endif
                    @if(setting('site.email'))
                        <div class="flex gap-3"><x-icon name="mail" :size="18" class="mt-0.5 text-muted" /><div><dt class="font-medium">{{ __('pages.email_us') }}</dt><dd class="text-muted"><a href="mailto:{{ setting('site.email') }}" class="hover:text-ink">{{ setting('site.email') }}</a></dd></div></div>
                    @endif
                </dl>
            </div>

            <div class="rounded-brand border border-line p-6 md:p-8">
                <form method="POST" action="{{ route('store.contact.send') }}" class="space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="name">{{ __('contact.name') }} <span class="text-accent" aria-hidden="true">*</span></label>
                            <input id="name" name="name" required class="field-input" value="{{ old('name', auth()->user()->name ?? '') }}">
                            @error('name')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="email">{{ __('contact.email') }} <span class="text-accent" aria-hidden="true">*</span></label>
                            <input id="email" type="email" name="email" required class="field-input" value="{{ old('email', auth()->user()->email ?? '') }}">
                            @error('email')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="phone">{{ __('contact.phone') }}</label>
                            <input id="phone" name="phone" class="field-input" value="{{ old('phone') }}">
                        </div>
                        <div>
                            <label class="field-label" for="subject">{{ __('contact.subject') }}</label>
                            <input id="subject" name="subject" class="field-input" value="{{ old('subject') }}">
                        </div>
                    </div>
                    <div>
                        <label class="field-label" for="message">{{ __('contact.message') }} <span class="text-accent" aria-hidden="true">*</span></label>
                        <textarea id="message" name="message" rows="6" required class="field-input">{{ old('message') }}</textarea>
                        @error('message')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn-primary w-full">{{ __('contact.send') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
