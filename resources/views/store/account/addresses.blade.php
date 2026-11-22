@extends('layouts.store')

@section('content')
    <div class="container-page py-10 md:py-14">
        <h1 class="font-heading text-4xl">{{ __('account.addresses') }}</h1>

        <div class="mt-8 grid gap-10 lg:grid-cols-[240px_1fr]">
            @include('store.account.partials.nav')

            <div class="space-y-8">
                <div class="grid gap-4 md:grid-cols-2">
                    @forelse($addresses as $address)
                        <div class="rounded-brand border border-line p-5 text-sm" x-data="{ edit: false }">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium">{{ $address->label }} @if($address->is_default)<span class="pill bg-canvas text-muted">{{ __('account.default_address') }}</span>@endif</p>
                                    <p class="mt-2">{{ $address->name }} · {{ $address->phone }}</p>
                                    <p class="mt-1 text-muted">{{ $address->one_line }}</p>
                                </div>
                                <button type="button" @click="edit = !edit" class="btn-ghost btn-sm p-1.5" aria-label="{{ __('admin.edit') }}">
                                    <x-icon name="edit" :size="15" />
                                </button>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-3 text-xs">
                                @unless($address->is_default)
                                    <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                                        @csrf
                                        <button type="submit" class="underline underline-offset-4">{{ __('account.make_default') }}</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-700 underline underline-offset-4">{{ __('account.delete') }}</button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('account.addresses.update', $address) }}" x-show="edit" x-cloak class="mt-4 space-y-3 border-t border-line pt-4">
                                @csrf @method('PATCH')
                                @include('store.account.partials.address-fields', ['address' => $address, 'governorates' => $governorates])
                                <button type="submit" class="btn-primary btn-sm">{{ __('account.save_address') }}</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-muted">{{ __('account.no_address') }}</p>
                    @endforelse
                </div>

                <div class="rounded-brand border border-line p-6">
                    <h2 class="font-heading text-2xl">{{ __('account.add_address') }}</h2>
                    <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf
                        @include('store.account.partials.address-fields', ['address' => null, 'governorates' => $governorates])
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary">{{ __('account.save_address') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
