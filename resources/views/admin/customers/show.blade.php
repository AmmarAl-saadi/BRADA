@extends('layouts.admin')

@section('title', $customer->name)

@section('content')
    <x-admin.page-header :title="$customer->name" :description="$customer->email">
        <a href="{{ route('admin.customers.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
        @can('customers.manage')
            <form method="POST" action="{{ route('admin.customers.block', $customer) }}">
                @csrf
                <button type="submit" class="{{ $customer->is_blocked ? 'admin-btn-secondary' : 'admin-btn-danger' }}">
                    {{ $customer->is_blocked ? __('admin.unblock') : __('admin.block') }}
                </button>
            </form>
        @endcan
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.stat :label="__('admin.orders')" :value="$orderCount" icon="box" />
        <x-admin.stat :label="__('admin.lifetime_value')" :value="money($lifetime)" icon="chart" />
        <x-admin.stat :label="__('admin.average_order')" :value="money($average)" icon="tag" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <div class="admin-card overflow-hidden">
            <h2 class="border-b border-stone-200 p-5 text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.order_history') }}</h2>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>{{ __('orders.number') }}</th>
                            <th>{{ __('admin.date') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th class="text-end">{{ __('admin.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer->orders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="font-medium hover:underline">{{ $order->number }}</a></td>
                                <td class="text-stone-500">{{ $order->created_at->format('d M Y') }}</td>
                                <td><x-admin.status-pill :label="$order->statusEnum()->label()" :color="$order->statusEnum()->color()" /></td>
                                <td class="text-end">{{ money($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-5 text-sm text-stone-500">{{ __('account.no_orders') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            @can('customers.manage')
                <div class="admin-card p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.notes') }}</h2>
                    <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="mt-3 space-y-3">
                        @csrf @method('PATCH')
                        <div>
                            <label class="admin-label">{{ __('admin.tags') }}</label>
                            <input name="tags" value="{{ implode(', ', $customer->tags ?? []) }}" class="admin-input" placeholder="VIP, Wholesale">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.internal_notes') }}</label>
                            <textarea name="notes" rows="5" class="admin-input">{{ $customer->notes }}</textarea>
                        </div>
                        <button type="submit" class="admin-btn-primary w-full">{{ __('admin.save') }}</button>
                    </form>
                </div>
            @endcan

            <div class="admin-card p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('account.addresses') }}</h2>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse($customer->addresses as $address)
                        <li>
                            <p class="font-medium">{{ $address->label }} @if($address->is_default)<span class="chip">{{ __('account.default_address') }}</span>@endif</p>
                            <p class="text-stone-500">{{ $address->one_line }}</p>
                        </li>
                    @empty
                        <li class="text-stone-500">{{ __('account.no_address') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
