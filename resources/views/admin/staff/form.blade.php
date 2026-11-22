@extends('layouts.admin')

@section('title', $staff->exists ? $staff->name : __('admin.add_staff'))

@section('content')
    <x-admin.page-header :title="$staff->exists ? $staff->name : __('admin.add_staff')" :description="__('admin.staff_form_intro')">
        <a href="{{ route('admin.staff.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
    </x-admin.page-header>

    <form method="POST" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" class="admin-card max-w-2xl space-y-4 p-6">
        @csrf
        @if($staff->exists) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="admin-label" for="name">{{ __('admin.name') }}</label>
                <input id="name" name="name" required class="admin-input" value="{{ old('name', $staff->name) }}">
            </div>
            <div>
                <label class="admin-label" for="email">{{ __('admin.email') }}</label>
                <input id="email" type="email" name="email" required class="admin-input" value="{{ old('email', $staff->email) }}">
            </div>
            <div>
                <label class="admin-label" for="phone">{{ __('admin.phone') }}</label>
                <input id="phone" name="phone" class="admin-input" value="{{ old('phone', $staff->phone) }}">
            </div>
            <div>
                <label class="admin-label" for="role">{{ __('admin.role') }}</label>
                <select id="role" name="role" class="admin-input">
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" @selected(old('role', $staff->roles->first()?->name) === $role->name)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="admin-label" for="status">{{ __('admin.status') }}</label>
                <select id="status" name="status" class="admin-input">
                    <option value="active" @selected(old('status', $staff->status) === 'active')>{{ __('admin.active') }}</option>
                    <option value="suspended" @selected(old('status', $staff->status) === 'suspended')>{{ __('admin.suspended') }}</option>
                </select>
            </div>
            <div>
                <label class="admin-label" for="password">{{ $staff->exists ? __('admin.new_password_optional') : __('admin.password') }}</label>
                <input id="password" type="password" name="password" class="admin-input" autocomplete="new-password" @required(! $staff->exists)>
            </div>
            <div>
                <label class="admin-label" for="password_confirmation">{{ __('admin.confirm_password') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="admin-input" autocomplete="new-password">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="must_change_password" value="0">
            <input type="checkbox" name="must_change_password" value="1" @checked(old('must_change_password', $staff->must_change_password)) class="rounded border-stone-300">
            {{ __('admin.force_password_change') }}
        </label>

        <button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button>
    </form>
@endsection
