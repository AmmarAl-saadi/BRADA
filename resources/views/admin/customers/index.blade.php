@extends('layouts.admin')

@section('title', __('admin.sidebar.customers'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.customers')" :description="__('admin.customers_intro')">
        <a href="{{ route('admin.customers.export') }}" class="admin-btn-secondary">{{ __('admin.export_csv') }}</a>
    </x-admin.page-header>

    <form method="GET" class="admin-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-48 flex-1">
            <label class="admin-label" for="q">{{ __('admin.search') }}</label>
            <input id="q" name="q" value="{{ request('q') }}" class="admin-input" placeholder="{{ __('admin.search_customers') }}">
        </div>
        <div>
            <label class="admin-label" for="tag">{{ __('admin.tag') }}</label>
            <select id="tag" name="tag" class="admin-input">
                <option value="">{{ __('admin.any') }}</option>
                @foreach($tags as $tag)
                    <option value="{{ $tag }}" @selected(request('tag') === $tag)>{{ $tag }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 pb-2.5 text-sm">
            <input type="checkbox" name="blocked" value="1" @checked(request('blocked')) class="rounded border-stone-300">
            {{ __('admin.blocked_only') }}
        </label>
        <button type="submit" class="admin-btn-secondary">{{ __('admin.filter') }}</button>
    </form>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.name') }}</th>
                        <th>{{ __('admin.contact') }}</th>
                        <th>{{ __('admin.orders') }}</th>
                        <th>{{ __('admin.lifetime_value') }}</th>
                        <th>{{ __('admin.tags') }}</th>
                        <th>{{ __('admin.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium hover:underline">{{ $customer->name }}</a>
                                <p class="text-xs text-stone-500">{{ __('admin.joined') }} {{ $customer->created_at->format('M Y') }}</p>
                            </td>
                            <td>
                                <p>{{ $customer->email }}</p>
                                <p class="text-xs text-stone-500">{{ $customer->phone }}</p>
                            </td>
                            <td>{{ $customer->orders_count }}</td>
                            <td>{{ money($customer->orders_sum_total ?? 0) }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @foreach(($customer->tags ?? []) as $tag)
                                        <span class="chip">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <x-admin.status-pill :label="$customer->is_blocked ? __('admin.blocked') : __('admin.active')" :color="$customer->is_blocked ? 'red' : 'emerald'" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.customers_intro')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
