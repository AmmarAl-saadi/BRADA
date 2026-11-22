@extends('layouts.admin')

@section('title', $order->number)

@section('content')
    <x-admin.page-header :title="$order->number" :description="$order->created_at->format('d M Y, H:i')">
        <a href="{{ route('admin.orders.invoice', $order) }}" class="admin-btn-secondary">{{ __('admin.invoice') }}</a>
        <a href="{{ route('admin.orders.packing', $order) }}" class="admin-btn-secondary">{{ __('admin.packing_slip') }}</a>
        <a href="{{ route('admin.orders.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <div class="space-y-6">
            <div class="admin-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-200 p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.items') }}</h2>
                    <x-admin.status-pill :label="$order->statusEnum()->label()" :color="$order->statusEnum()->color()" />
                </div>
                <ul class="divide-y divide-stone-100">
                    @foreach($order->items as $item)
                        <li class="flex items-center gap-4 p-4">
                            <div class="h-16 w-14 shrink-0 overflow-hidden rounded bg-stone-100">
                                @if($item->image)
                                    <img src="{{ media_url($item->image) }}" alt="" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-medium">{{ $item->name }}</p>
                                <p class="text-xs text-stone-500">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }} · {{ $item->sku }}</p>
                                <p class="text-xs text-stone-500">{{ money($item->price) }} × {{ $item->quantity }}</p>
                            </div>
                            <p class="text-sm font-medium">{{ money($item->total) }}</p>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-2 border-t border-stone-200 bg-stone-50 p-5 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('cart.subtotal') }}</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if((float) $order->discount > 0)
                        <div class="flex justify-between text-emerald-700"><dt>{{ __('cart.discount') }} ({{ $order->coupon_code }})</dt><dd>−{{ money($order->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('cart.shipping') }}</dt><dd>{{ money($order->shipping_cost) }}</dd></div>
                    @if((float) $order->tax > 0)
                        <div class="flex justify-between"><dt class="text-stone-500">{{ app(\App\Services\PricingService::class)->taxLabel() }}</dt><dd>{{ money($order->tax) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-stone-200 pt-2 font-semibold"><dt>{{ __('cart.total') }}</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </div>

            <div class="admin-card p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.timeline') }}</h2>
                <ol class="mt-4 space-y-4">
                    @foreach($order->histories as $history)
                        <li class="flex gap-3 text-sm">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-stone-800"></span>
                            <div>
                                <p class="font-medium">{{ $history->statusEnum()->label() }}</p>
                                <p class="text-xs text-stone-500">
                                    {{ $history->created_at->format('d M Y, H:i') }}
                                    @if($history->user) · {{ $history->user->name }} @endif
                                    @if($history->note) — {{ $history->note }} @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="space-y-6">
            @can('orders.manage')
                <div class="admin-card p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.update_status') }}</h2>
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3 space-y-3">
                        @csrf @method('PATCH')
                        <select name="status" class="admin-input">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="note" class="admin-input" placeholder="{{ __('admin.note_optional') }}">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="hidden" name="notify" value="0">
                            <input type="checkbox" name="notify" value="1" checked class="rounded border-stone-300">
                            {{ __('admin.email_customer') }}
                        </label>
                        <button type="submit" class="admin-btn-primary w-full">{{ __('admin.update_status') }}</button>
                    </form>

                    @if($nextSteps)
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach($nextSteps as $step)
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $step->value }}">
                                    <input type="hidden" name="notify" value="1">
                                    <button type="submit" class="rounded-full border border-stone-300 px-2.5 py-1 text-xs hover:bg-stone-50">→ {{ $step->label() }}</button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endcan

            <div class="admin-card p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.customer') }}</h2>
                <div class="mt-3 space-y-1 text-sm">
                    <p class="font-medium">{{ $order->customer_name }}</p>
                    <p class="text-stone-500">{{ $order->email }}</p>
                    <p class="text-stone-500">{{ $order->customer_phone }}</p>
                    @if($order->user)
                        <a href="{{ route('admin.customers.show', $order->user) }}" class="inline-block text-xs underline underline-offset-4">{{ __('admin.view_profile') }}</a>
                    @endif
                </div>

                @php($address = $order->shipping_address ?? [])
                <div class="mt-4 border-t border-stone-200 pt-3 text-sm">
                    <p class="text-xs uppercase tracking-wider text-stone-400">{{ __('orders.ship_to') }}</p>
                    <p class="mt-1">{{ $address['line1'] ?? '—' }}</p>
                    <p class="text-stone-500">{{ collect([$address['line2'] ?? null, $address['city'] ?? null, $address['governorate'] ?? null])->filter()->implode(', ') }}</p>
                </div>
            </div>

            @can('orders.manage')
                <div class="admin-card p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.payment') }}</h2>
                    <p class="mt-2 text-sm">{{ $order->paymentMethodLabel() }}</p>
                    <x-admin.status-pill :label="$order->paymentStatusEnum()->label()" :color="$order->paymentStatusEnum()->color()" class="mt-2" />

                    <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="mt-4 space-y-3">
                        @csrf @method('PATCH')
                        <div>
                            <label class="admin-label">{{ __('admin.tracking_number') }}</label>
                            <input name="tracking_number" value="{{ $order->tracking_number }}" class="admin-input">
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.payment_status') }}</label>
                            <select name="payment_status" class="admin-input">
                                @foreach($paymentStatuses as $value => $label)
                                    <option value="{{ $value }}" @selected($order->payment_status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="admin-label">{{ __('admin.internal_notes') }}</label>
                            <textarea name="notes" rows="2" class="admin-input">{{ $order->notes }}</textarea>
                        </div>
                        <button type="submit" class="admin-btn-secondary w-full">{{ __('admin.save') }}</button>
                    </form>

                    <div class="mt-3 flex flex-wrap gap-2">
                        @if($order->payment_status !== 'paid')
                            <form method="POST" action="{{ route('admin.orders.paid', $order) }}">
                                @csrf
                                <button type="submit" class="admin-btn-secondary btn-sm">{{ __('admin.mark_paid') }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.orders.email', $order) }}">
                            @csrf
                            <button type="submit" class="admin-btn-secondary btn-sm">{{ __('admin.resend_email') }}</button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="mt-3 border-t border-stone-200 pt-3" data-confirm="{{ __('admin.confirm_refund') }}">
                        @csrf
                        <input name="note" class="admin-input mb-2" placeholder="{{ __('admin.refund_note') }}">
                        <button type="submit" class="admin-btn-danger btn-sm">{{ __('admin.record_refund') }}</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
@endsection
