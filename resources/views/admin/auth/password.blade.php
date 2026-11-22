@extends('layouts.admin')

@section('title', __('admin.new_password'))

@section('content')
    <div class="mx-auto max-w-md">
        <x-admin.page-header :title="__('admin.new_password')" :description="__('admin.change_password_first')" />

        <form method="POST" action="{{ route('admin.password.update') }}" class="admin-card space-y-4 p-6">
            @csrf
            <div>
                <label class="admin-label" for="current_password">{{ __('admin.current_password') }}</label>
                <input id="current_password" type="password" name="current_password" required class="admin-input" autocomplete="current-password">
            </div>
            <div>
                <label class="admin-label" for="password">{{ __('admin.new_password') }}</label>
                <input id="password" type="password" name="password" required class="admin-input" autocomplete="new-password">
            </div>
            <div>
                <label class="admin-label" for="password_confirmation">{{ __('admin.confirm_password') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required class="admin-input" autocomplete="new-password">
            </div>
            <button type="submit" class="admin-btn-primary w-full">{{ __('admin.save') }}</button>
        </form>
    </div>
@endsection
