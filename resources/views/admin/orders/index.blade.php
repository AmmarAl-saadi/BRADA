@extends('layouts.admin')

@section('title', __('admin.sidebar.orders'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.orders')" :description="__('admin.orders_intro')" />

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.index') }}"
           class="rounded-lg border px-3 py-1.5 text-sm {{ !request('status') ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-600' }}">
            {{ __('admin.all') }}
        </a>
        @foreach($statuses as $value => $label)
            <a href="{{ route('admin.orders.index', ['status' => $value]) }}"
               class="rounded-lg border px-3 py-1.5 text-sm {{ request('status') === $value ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-600' }}">
                {{ $label }} <span class="opacity-60">{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="admin-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-48 flex-1">
            <label class="admin-label" for="q">{{ __('admin.search') }}</label>
            <input id="q" name="q" value="{{ request('q') }}" class="admin-input" placeholder="{{ __('admin.search_orders') }}">
        </div>
        <div>
            <label class="admin-label" for="from">{{ __('admin.from') }}</label>
            <input id="from" type="date" name="from" value="{{ request('from') }}" class="admin-input">
        </div>
        <div>
            <label class="admin-label" for="to">{{ __('admin.to') }}</label>
            <input id="to" type="date" name="to" value="{{ request('to') }}" class="admin-input">
        </div>
        <div>
            <label class="admin-label" for="payment_status">{{ __('admin.payment') }}</label>
            <select id="payment_status" name="payment_status" class="admin-input">
                <option value="">{{ __('admin.any') }}</option>
                @foreach($paymentStatuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="status" value="{{ request('status') }}">
        <button type="submit" class="admin-btn-secondary">{{ __('admin.filter') }}</button>
        <a href="{{ route('admin.orders.index') }}" class="admin-btn-secondary">{{ __('admin.reset') }}</a>
    </form>

    <div class="admin-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-200 bg-stone-50 px-4 py-3 text-sm">
            <span class="text-stone-500">{{ $totals['count'] }} {{ __('admin.orders') }}</span>
            <span class="font-medium">{{ __('admin.revenue') }}: {{ money($totals['revenue']) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('orders.number') }}</th>
                        <th>{{ __('admin.customer') }}</th>
                        <th>{{ __('admin.date') }}</th>
                        <th>{{ __('admin.items') }}</th>
                        <th>{{ __('admin.payment') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th class="text-end">{{ __('admin.total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-medium whitespace-nowrap hover:underline">{{ $order->number }}</a>
                                @if($order->tracking_number)
                                    <p class="text-xs text-stone-500">{{ $order->tracking_number }}</p>
                                @endif
                            </td>
                            <td>
                                <p>{{ $order->customer_name }}</p>
                                <p class="text-xs text-stone-500">{{ $order->email }}</p>
                            </td>
                            <td class="whitespace-nowrap text-stone-500">{{ $order->created_at->format('d M Y') }}</td>
                            <td>{{ $order->items_count }}</td>
                            <td>
                                <x-admin.status-pill :label="$order->paymentStatusEnum()->label()" :color="$order->paymentStatusEnum()->color()" />
                            </td>
                            <td><x-admin.status-pill :label="$order->statusEnum()->label()" :color="$order->statusEnum()->color()" /></td>
                            <td class="text-end font-medium">{{ money($order->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.orders_empty')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
