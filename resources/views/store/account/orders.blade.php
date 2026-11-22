@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <h1 class="font-heading text-4xl">{{ __('account.orders') }}</h1>

        <div class="mt-8 grid gap-10 lg:grid-cols-[240px_1fr]">
            @include('store.account.partials.nav')

            <div>
                @if($orders->isEmpty())
                    <div class="rounded-brand border border-dashed border-line p-10 text-center">
                        <p class="font-heading text-2xl">{{ __('account.no_orders') }}</p>
                        <p class="mt-2 text-sm text-muted">{{ __('account.no_orders_hint') }}</p>
                        <a href="{{ route('store.shop') }}" class="btn-primary mt-6">{{ __('cart.continue_shopping') }}</a>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($orders as $order)
                            <article class="rounded-brand border border-line">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                                    <div>
                                        <p class="font-medium">{{ $order->number }}</p>
                                        <p class="text-xs text-muted">{{ $order->placed_at?->format('d M Y') }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="pill bg-canvas text-ink">{{ $order->statusEnum()->label() }}</span>
                                        <span class="pill bg-canvas text-muted">{{ $order->paymentStatusEnum()->label() }}</span>
                                        <span class="font-medium">{{ money($order->total) }}</span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-4 px-5 py-4">
                                    <div class="flex -space-x-2">
                                        @foreach($order->items->take(4) as $item)
                                            <div class="h-12 w-10 overflow-hidden rounded border border-line bg-canvas">
                                                @if($item->image)
                                                    <img src="{{ media_url($item->image) }}" alt="" class="h-full w-full object-cover">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    <p class="text-sm text-muted">{{ $order->item_count }} {{ __('cart.items') }}</p>
                                    <div class="ms-auto flex gap-2">
                                        <a href="{{ route('account.orders.show', $order) }}" class="btn-outline btn-sm">{{ __('account.overview') }}</a>
                                        <form method="POST" action="{{ route('account.orders.reorder', $order) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">{{ __('account.reorder') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
