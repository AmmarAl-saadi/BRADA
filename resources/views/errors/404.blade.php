@extends('layouts.store')

@section('content')
    <div class="container-page py-24 text-center">
        <p class="eyebrow">404</p>
        <h1 class="mt-3 font-heading text-4xl">{{ __('pages.not_found_title') }}</h1>
        <p class="mx-auto mt-4 max-w-md text-sm text-muted">{{ __('pages.not_found_text') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary">{{ __('pages.back_home') }}</a>
            <a href="{{ route('store.shop') }}" class="btn-outline">{{ __('shop.all_products') }}</a>
        </div>
    </div>
@endsection
