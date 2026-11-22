@extends('layouts.admin')

@section('title', __('admin.sidebar.coupons'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.coupons')" :description="__('admin.coupons_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]" x-data="{ editing: null }">
        <div class="admin-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>{{ __('admin.code') }}</th>
                            <th>{{ __('admin.type') }}</th>
                            <th>{{ __('admin.value') }}</th>
                            <th>{{ __('admin.usage') }}</th>
                            <th>{{ __('admin.validity') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th class="text-end">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($coupons as $coupon)
                            <tr>
                                <td>
                                    <p class="font-mono text-sm font-medium">{{ $coupon->code }}</p>
                                    <p class="text-xs text-stone-500">{{ $coupon->name }}</p>
                                </td>
                                <td>{{ $coupon->typeEnum()->label() }}</td>
                                <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : ($coupon->type === 'fixed' ? money($coupon->value) : '—') }}</td>
                                <td>{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
                                <td class="text-xs text-stone-500">
                                    {{ $coupon->starts_at?->format('d M Y') ?? '—' }} → {{ $coupon->ends_at?->format('d M Y') ?? '—' }}
                                </td>
                                <td><x-admin.status-pill :label="$coupon->is_active ? __('admin.active') : __('admin.inactive')" :color="$coupon->is_active ? 'emerald' : 'stone'" /></td>
                                <td class="text-end">
                                    <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" @click="editing = {{ $coupon->id }}">
                                        <x-icon name="edit" :size="16" />
                                    </button>
                                </td>
                            </tr>
                            <tr x-show="editing === {{ $coupon->id }}" x-cloak>
                                <td colspan="7" class="bg-stone-50">
                                    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}" class="grid gap-3 sm:grid-cols-4">
                                        @csrf @method('PUT')
                                        <div><label class="admin-label">{{ __('admin.code') }}</label><input name="code" required class="admin-input" value="{{ $coupon->code }}"></div>
                                        <div><label class="admin-label">{{ __('admin.name') }}</label><input name="name" class="admin-input" value="{{ $coupon->name }}"></div>
                                        <div>
                                            <label class="admin-label">{{ __('admin.type') }}</label>
                                            <select name="type" class="admin-input">
                                                @foreach($types as $value => $label)
                                                    <option value="{{ $value }}" @selected($coupon->type === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div><label class="admin-label">{{ __('admin.value') }}</label><input type="number" step="0.001" name="value" class="admin-input" value="{{ $coupon->value }}"></div>
                                        <div><label class="admin-label">{{ __('admin.min_order') }}</label><input type="number" step="0.001" name="min_order" class="admin-input" value="{{ $coupon->min_order }}"></div>
                                        <div><label class="admin-label">{{ __('admin.max_uses') }}</label><input type="number" name="max_uses" class="admin-input" value="{{ $coupon->max_uses }}"></div>
                                        <div><label class="admin-label">{{ __('admin.per_customer') }}</label><input type="number" name="per_user_limit" class="admin-input" value="{{ $coupon->per_user_limit }}"></div>
                                        <div><label class="admin-label">{{ __('admin.starts_at') }}</label><input type="datetime-local" name="starts_at" class="admin-input" value="{{ $coupon->starts_at?->format('Y-m-d\TH:i') }}"></div>
                                        <div><label class="admin-label">{{ __('admin.ends_at') }}</label><input type="datetime-local" name="ends_at" class="admin-input" value="{{ $coupon->ends_at?->format('Y-m-d\TH:i') }}"></div>
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="hidden" name="is_active" value="0">
                                            <input type="checkbox" name="is_active" value="1" @checked($coupon->is_active) class="rounded border-stone-300">
                                            {{ __('admin.active') }}
                                        </label>
                                        <div class="sm:col-span-4">
                                            <button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button>
                                        </div>
                                    </form>
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.coupons_intro')" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_coupon') }}</h2>
            <form method="POST" action="{{ route('admin.coupons.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="admin-label" for="code">{{ __('admin.code') }}</label>
                    <input id="code" name="code" required class="admin-input font-mono uppercase" value="{{ old('code') }}">
                </div>
                <div>
                    <label class="admin-label" for="type">{{ __('admin.type') }}</label>
                    <select id="type" name="type" class="admin-input">
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="value">{{ __('admin.value') }}</label>
                    <input id="value" type="number" step="0.001" name="value" required class="admin-input" value="{{ old('value', 10) }}">
                </div>
                <div>
                    <label class="admin-label" for="min_order">{{ __('admin.min_order') }}</label>
                    <input id="min_order" type="number" step="0.001" name="min_order" class="admin-input" value="{{ old('min_order') }}">
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-stone-300">
                    {{ __('admin.active') }}
                </label>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_coupon') }}</button>
            </form>
        </div>
    </div>
@endsection
