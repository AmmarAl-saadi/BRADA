@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <h1 class="font-heading text-4xl">{{ __('account.dashboard') }}</h1>

        <div class="mt-8 grid gap-10 lg:grid-cols-[240px_1fr]">
            @include('store.account.partials.nav')

            <div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-brand border border-line p-5">
                        <p class="eyebrow">{{ __('account.total_orders') }}</p>
                        <p class="mt-2 font-heading text-3xl">{{ $stats['orders'] }}</p>
                    </div>
                    <div class="rounded-brand border border-line p-5">
                        <p class="eyebrow">{{ __('account.total_spent') }}</p>
                        <p class="mt-2 font-heading text-3xl">{{ money($stats['spent']) }}</p>
                    </div>
                    <div class="rounded-brand border border-line p-5">
                        <p class="eyebrow">{{ __('account.saved_items') }}</p>
                        <p class="mt-2 font-heading text-3xl">{{ $stats['wishlist'] }}</p>
                    </div>
                </div>

                <div class="mt-10 flex items-center justify-between">
                    <h2 class="font-heading text-2xl">{{ __('account.recent_orders') }}</h2>
                    <a href="{{ route('account.orders') }}" class="text-sm link-underline">{{ __('account.view_all') }}</a>
                </div>

                @if($recentOrders->isEmpty())
                    <div class="mt-5 rounded-brand border border-dashed border-line p-8 text-center">
                        <p class="text-sm font-medium">{{ __('account.no_orders') }}</p>
                        <p class="mt-1 text-sm text-muted">{{ __('account.no_orders_hint') }}</p>
                        <a href="{{ route('store.shop') }}" class="btn-primary btn-sm mt-5">{{ __('cart.continue_shopping') }}</a>
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach($recentOrders as $order)
                            <a href="{{ route('account.orders.show', $order) }}"
                               class="flex flex-wrap items-center justify-between gap-4 rounded-brand border border-line p-4 transition hover:border-primary">
                                <div>
                                    <p class="font-medium">{{ $order->number }}</p>
                                    <p class="text-xs text-muted">{{ $order->placed_at?->format('d M Y') }} · {{ $order->item_count }} {{ __('cart.items') }}</p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="pill bg-canvas text-ink">{{ $order->statusEnum()->label() }}</span>
                                    <span class="font-medium">{{ money($order->total) }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="mt-10">
                    <div class="flex items-center justify-between">
                        <h2 class="font-heading text-2xl">{{ __('account.default_address') }}</h2>
                        <a href="{{ route('account.addresses') }}" class="text-sm link-underline">{{ __('admin.edit') }}</a>
                    </div>
                    <div class="mt-4 rounded-brand border border-line p-5 text-sm">
                        @if($defaultAddress)
                            <p class="font-medium">{{ $defaultAddress->name }} · {{ $defaultAddress->phone }}</p>
                            <p class="mt-1 text-muted">{{ $defaultAddress->one_line }}</p>
                        @else
                            <p class="text-muted">{{ __('account.no_address') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
