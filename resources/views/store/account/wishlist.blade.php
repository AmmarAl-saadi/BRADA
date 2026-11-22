@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <h1 class="font-heading text-4xl">{{ __('account.wishlist') }}</h1>

        <div class="mt-8 grid gap-10 lg:grid-cols-[240px_1fr]">
            @if(auth()->check())
                @include('store.account.partials.nav')
            @endif

            <div>
                @if($products->isEmpty())
                    <div class="rounded-brand border border-dashed border-line p-10 text-center">
                        <p class="font-heading text-2xl">{{ __('account.wishlist_empty') }}</p>
                        <p class="mt-2 text-sm text-muted">{{ __('account.wishlist_empty_hint') }}</p>
                        <a href="{{ route('store.shop') }}" class="btn-primary mt-6">{{ __('cart.continue_shopping') }}</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3">
                        @foreach($products as $product)
                            <x-store.product-card :product="$product" />
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
