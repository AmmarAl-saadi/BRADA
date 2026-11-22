@extends('layouts.admin')

@section('title', __('admin.sidebar.inventory'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.inventory')" :description="__('admin.inventory_intro')">
        <a href="{{ route('admin.inventory.movements') }}" class="admin-btn-secondary">{{ __('admin.stock_history') }}</a>
        <a href="{{ route('admin.inventory.export') }}" class="admin-btn-secondary">{{ __('admin.export_csv') }}</a>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-4">
        <x-admin.stat :label="__('admin.units_in_stock')" :value="$totals['units']" icon="box" />
        <x-admin.stat :label="__('admin.skus')" :value="$totals['skus']" icon="tag" />
        <x-admin.stat :label="__('admin.low_stock')" :value="$totals['low']" icon="info" />
        <x-admin.stat :label="__('admin.out_of_stock')" :value="$totals['out']" icon="info" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[2fr_1fr]">
        <div>
            <form method="GET" class="admin-card mb-4 flex flex-wrap items-end gap-3 p-4">
                <div class="min-w-48 flex-1">
                    <label class="admin-label" for="q">{{ __('admin.search') }}</label>
                    <input id="q" name="q" value="{{ request('q') }}" class="admin-input" placeholder="SKU, {{ __('admin.product') }}…">
                </div>
                <label class="flex items-center gap-2 pb-2.5 text-sm">
                    <input type="checkbox" name="low_stock" value="1" @checked(request('low_stock')) class="rounded border-stone-300">
                    {{ __('admin.low_stock') }}
                </label>
                <label class="flex items-center gap-2 pb-2.5 text-sm">
                    <input type="checkbox" name="out_of_stock" value="1" @checked(request('out_of_stock')) class="rounded border-stone-300">
                    {{ __('admin.out_of_stock') }}
                </label>
                <button type="submit" class="admin-btn-secondary">{{ __('admin.filter') }}</button>
            </form>

            <div class="admin-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>{{ __('admin.product') }}</th>
                                <th>{{ __('admin.variant') }}</th>
                                <th>{{ __('admin.sku') }}</th>
                                <th>{{ __('admin.stock') }}</th>
                                <th class="text-end">{{ __('admin.update') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($variants as $variant)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.products.edit', $variant->product) }}" class="font-medium hover:underline">
                                            {{ $variant->product?->name }}
                                        </a>
                                    </td>
                                    <td class="text-stone-500">{{ $variant->label ?: '—' }}</td>
                                    <td class="font-mono text-xs">{{ $variant->sku }}</td>
                                    <td>
                                        <span class="inline-flex items-center gap-2">
                                            {{ $variant->stock }}
                                            @if($variant->stock === 0)
                                                <x-admin.status-pill :label="__('admin.out_of_stock')" color="red" />
                                            @elseif($variant->stock <= $variant->low_stock_threshold)
                                                <x-admin.status-pill :label="__('admin.low_stock')" color="amber" />
                                            @endif
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @can('inventory.manage')
                                            <form method="POST" action="{{ route('admin.inventory.update', $variant) }}" class="flex items-center justify-end gap-2">
                                                @csrf @method('PATCH')
                                                <input type="number" name="stock" min="0" value="{{ $variant->stock }}" class="admin-input w-20 text-xs">
                                                <input name="note" placeholder="{{ __('admin.note') }}" class="admin-input w-28 text-xs">
                                                <button type="submit" class="admin-btn-secondary btn-sm">{{ __('admin.save') }}</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.no_results_hint')" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $variants->links() }}</div>
        </div>

        <div class="space-y-6">
            @can('inventory.manage')
                <div class="admin-card p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.import_stock') }}</h2>
                    <form method="POST" action="{{ route('admin.inventory.import') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                        @csrf
                        <input type="file" name="file" accept=".csv,text/csv" required class="admin-input">
                        <p class="text-xs text-stone-500">{{ __('admin.import_hint') }}</p>
                        <button type="submit" class="admin-btn-primary w-full">{{ __('admin.import_csv') }}</button>
                    </form>

                    @if(session('import_skipped'))
                        <div class="mt-4 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                            <p class="font-medium">{{ __('admin.skipped_rows') }}</p>
                            <p class="mt-1">{{ implode(', ', array_slice(session('import_skipped'), 0, 10)) }}</p>
                        </div>
                    @endif
                </div>
            @endcan

            <div class="admin-card p-6 text-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.how_stock_works') }}</h2>
                <ul class="mt-3 space-y-2 text-xs text-stone-600">
                    <li>• {{ __('admin.stock_rule_sale') }}</li>
                    <li>• {{ __('admin.stock_rule_cancel') }}</li>
                    <li>• {{ __('admin.stock_rule_log') }}</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
