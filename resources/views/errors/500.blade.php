@extends('layouts.store')

@section('content')
    <div class="container-page py-24 text-center">
        <p class="eyebrow">500</p>
        <h1 class="mt-3 font-heading text-4xl">{{ __('pages.error_title') }}</h1>
        <p class="mx-auto mt-4 max-w-md text-sm text-muted">
            {{ __('pages.not_found_text') }}
            @if(setting('site.email'))
                <a href="mailto:{{ setting('site.email') }}" class="underline underline-offset-4">{{ setting('site.email') }}</a>
            @endif
        </p>
        <a href="{{ route('home') }}" class="btn-primary mt-8">{{ __('pages.back_home') }}</a>
    </div>
@endsection
