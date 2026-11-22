@extends('layouts.admin')

@section('title', __('admin.stock_history'))

@section('content')
    <x-admin.page-header :title="__('admin.stock_history')" :description="__('admin.stock_history_intro')">
        <a href="{{ route('admin.inventory.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
    </x-admin.page-header>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.date') }}</th>
                        <th>{{ __('admin.product') }}</th>
                        <th>{{ __('admin.change') }}</th>
                        <th>{{ __('admin.reason') }}</th>
                        <th>{{ __('admin.by') }}</th>
                        <th>{{ __('admin.order') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap text-stone-500">{{ $movement->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <p class="font-medium">{{ $movement->variant?->product?->name }}</p>
                                <p class="text-xs text-stone-500">{{ $movement->variant?->sku }} · {{ $movement->variant?->label }}</p>
                            </td>
                            <td class="{{ $movement->change > 0 ? 'text-emerald-700' : 'text-red-600' }} font-medium">
                                {{ $movement->change > 0 ? '+' : '' }}{{ $movement->change }}
                            </td>
                            <td>
                                <p>{{ ucfirst(str_replace('_', ' ', $movement->reason)) }}</p>
                                @if($movement->note)<p class="text-xs text-stone-500">{{ $movement->note }}</p>@endif
                            </td>
                            <td class="text-stone-500">{{ $movement->user?->name ?? __('admin.system') }}</td>
                            <td class="text-stone-500">{{ $movement->order?->number ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.stock_history_intro')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
@endsection
