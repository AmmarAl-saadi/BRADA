@extends('layouts.admin')

@section('title', __('admin.sidebar.dashboard'))

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
@endpush

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.dashboard')" :description="setting('site.tagline')">
        <a href="{{ route('admin.products.create') }}" class="admin-btn-primary">
            <x-icon name="plus" :size="16" /> {{ __('admin.create') }} {{ __('admin.sidebar.products') }}
        </a>
        <a href="{{ route('admin.orders.index') }}" class="admin-btn-secondary">{{ __('admin.sidebar.orders') }}</a>
    </x-admin.page-header>

    @if(!$installed)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-amber-900">{{ __('setup.progress') }}</p>
                    <p class="mt-1 text-sm text-amber-800">{{ __('setup.intro') }}</p>
                </div>
                <a href="{{ route('admin.setup') }}" class="admin-btn bg-amber-900 text-white hover:bg-amber-800">{{ __('setup.title') }}</a>
            </div>
            <ul class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($checklist as $item)
                    <li class="flex items-center gap-2 text-sm {{ $item['done'] ? 'text-amber-900' : 'text-amber-700' }}">
                        <x-icon :name="$item['done'] ? 'check' : 'info'" :size="15" />
                        {{ $item['label'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat :label="__('admin.sales_today')" :value="money($salesToday)" :hint="$ordersToday.' '.__('admin.orders_today')" icon="chart" />
        <x-admin.stat :label="__('admin.sales_month')" :value="money($salesMonth)" :hint="$ordersMonth.' '.__('admin.orders_month')" icon="tag" />
        <x-admin.stat :label="__('admin.new_customers')" :value="$newCustomers" :hint="__('admin.last_30_days')" icon="users" />
        <x-admin.stat :label="__('admin.pending_reviews')" :value="$pendingReviews" :hint="$unreadMessages.' '.__('admin.unread_messages')" icon="star" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="admin-card p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.revenue') }}</h2>
                <div class="flex gap-1 rounded-lg bg-stone-100 p-1">
                    @foreach([7, 30, 90] as $range)
                        <a href="{{ route('admin.dashboard', ['days' => $range]) }}"
                           class="rounded-md px-2.5 py-1 text-xs font-medium {{ $days === $range ? 'bg-white text-stone-900 shadow-sm' : 'text-stone-500' }}">
                            {{ $range }}d
                        </a>
                    @endforeach
                </div>
            </div>
            <canvas id="revenue-chart" height="120" class="mt-4 w-full"></canvas>
        </div>

        <div class="admin-card p-5">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.orders_by_status') }}</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach(\App\Enums\OrderStatus::cases() as $status)
                    <li class="flex items-center justify-between">
                        <span class="text-stone-600">{{ $status->label() }}</span>
                        <span class="font-medium">{{ $byStatus[$status->value] ?? 0 }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="admin-card">
            <div class="flex items-center justify-between border-b border-stone-200 p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.low_stock') }}</h2>
                @can('inventory.view')
                    <a href="{{ route('admin.inventory.index', ['low_stock' => 1]) }}" class="text-xs font-medium text-stone-600 underline underline-offset-4">{{ __('shop.view_all') }}</a>
                @endcan
            </div>
            @if($lowStock->isEmpty())
                <p class="p-5 text-sm text-stone-500">{{ __('admin.no_results') }}</p>
            @else
                <ul class="divide-y divide-stone-100">
                    @foreach($lowStock as $variant)
                        <li class="flex items-center justify-between gap-3 p-4 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $variant->product?->name }}</p>
                                <p class="text-xs text-stone-500">{{ $variant->label }} · {{ $variant->sku }}</p>
                            </div>
                            <x-admin.status-pill :label="(string) $variant->stock" :color="$variant->stock === 0 ? 'red' : 'amber'" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="admin-card">
            <div class="flex items-center justify-between border-b border-stone-200 p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.top_products') }}</h2>
            </div>
            @if($topProducts->isEmpty())
                <p class="p-5 text-sm text-stone-500">{{ __('admin.no_results') }}</p>
            @else
                <ul class="divide-y divide-stone-100">
                    @foreach($topProducts as $row)
                        <li class="flex items-center justify-between gap-3 p-4 text-sm">
                            <span class="truncate">{{ $row->name }}</span>
                            <span class="whitespace-nowrap text-stone-500">{{ $row->sold }} · {{ money($row->revenue) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="admin-card mt-6">
        <div class="flex items-center justify-between border-b border-stone-200 p-5">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.latest_orders') }}</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-stone-600 underline underline-offset-4">{{ __('shop.view_all') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('orders.number') }}</th>
                        <th>{{ __('admin.name') }}</th>
                        <th>{{ __('admin.date') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th class="text-end">{{ __('admin.total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentOrders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="font-medium whitespace-nowrap hover:underline">{{ $order->number }}</a></td>
                            <td>{{ $order->customer_name }}</td>
                            <td class="text-stone-500">{{ $order->created_at->format('d M, H:i') }}</td>
                            <td><x-admin.status-pill :label="$order->statusEnum()->label()" :color="$order->statusEnum()->color()" /></td>
                            <td class="text-end font-medium">{{ money($order->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('revenue-chart');
            if (!canvas || typeof Chart === 'undefined') return;

            const labels = @json($revenue->pluck('day'));
            const values = @json($revenue->pluck('revenue'));

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        borderColor: '#1c1917',
                        backgroundColor: 'rgba(28,25,23,0.06)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 0,
                        borderWidth: 2,
                    }],
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxTicksLimit: 8, color: '#78716c' } },
                        y: { grid: { color: '#f5f5f4' }, ticks: { color: '#78716c' }, beginAtZero: true },
                    },
                    maintainAspectRatio: false,
                },
            });
        });
    </script>
@endpush
