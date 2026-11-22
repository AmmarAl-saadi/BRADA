@extends('layouts.admin')

@section('title', __('admin.sidebar.roles'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.roles')" :description="__('admin.roles_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1.7fr_1fr]" x-data="{ editing: null }">
        <div class="space-y-3">
            @foreach($roles as $role)
                <div class="admin-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $role->name }}</p>
                            <p class="text-xs text-stone-500">
                                {{ $role->users_count }} {{ __('admin.staff') }} · {{ $role->permissions->count() }} {{ __('admin.permissions') }}
                            </p>
                        </div>
                        @if($role->name !== 'Manager')
                            <button type="button" class="admin-btn-secondary btn-sm" @click="editing = editing === {{ $role->id }} ? null : {{ $role->id }}">
                                {{ __('admin.edit_permissions') }}
                            </button>
                        @else
                            <x-admin.status-pill :label="__('admin.full_access')" color="emerald" />
                        @endif
                    </div>

                    @if($role->name !== 'Manager')
                        <form method="POST" action="{{ route('admin.roles.update', $role) }}" x-show="editing === {{ $role->id }}" x-cloak class="mt-4 space-y-4 border-t border-stone-200 pt-4">
                            @csrf @method('PUT')
                            <div>
                                <label class="admin-label">{{ __('admin.role_name') }}</label>
                                <input name="name" required class="admin-input" value="{{ $role->name }}">
                            </div>

                            @foreach($groups as $group => $permissions)
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">{{ $group }}</p>
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        @foreach($permissions as $name => $label)
                                            <label class="flex items-start gap-2 text-sm">
                                                <input type="checkbox" name="permissions[]" value="{{ $name }}"
                                                       @checked($role->hasPermissionTo($name)) class="mt-0.5 rounded border-stone-300">
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="flex gap-2">
                                <button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_role') }}</h2>
            <form method="POST" action="{{ route('admin.roles.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="admin-label" for="role-name">{{ __('admin.role_name') }}</label>
                    <input id="role-name" name="name" required class="admin-input" placeholder="{{ __('admin.role_example') }}">
                </div>

                @foreach($groups as $group => $permissions)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">{{ $group }}</p>
                        <div class="mt-2 space-y-1.5">
                            @foreach($permissions as $name => $label)
                                <label class="flex items-start gap-2 text-sm">
                                    <input type="checkbox" name="permissions[]" value="{{ $name }}" class="mt-0.5 rounded border-stone-300">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_role') }}</button>
            </form>
        </div>
    </div>
@endsection
