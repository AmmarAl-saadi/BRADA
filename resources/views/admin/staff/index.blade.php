@extends('layouts.admin')

@section('title', __('admin.sidebar.staff'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.staff')" :description="__('admin.staff_intro')">
        @can('staff.manage')
            <a href="{{ route('admin.staff.create') }}" class="admin-btn-primary">{{ __('admin.add_staff') }}</a>
        @endcan
    </x-admin.page-header>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.name') }}</th>
                        <th>{{ __('admin.role') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th>{{ __('admin.last_login') }}</th>
                        <th class="text-end">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staff as $member)
                        <tr>
                            <td>
                                <p class="font-medium">{{ $member->name }}</p>
                                <p class="text-xs text-stone-500">{{ $member->email }}</p>
                            </td>
                            <td>{{ $member->roles->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td>
                                <x-admin.status-pill :label="$member->status === 'active' ? __('admin.active') : __('admin.suspended')" :color="$member->status === 'active' ? 'emerald' : 'stone'" />
                                @if($member->must_change_password)
                                    <x-admin.status-pill :label="__('admin.must_change')" color="amber" class="ms-1" />
                                @endif
                            </td>
                            <td class="text-xs text-stone-500">{{ $member->last_login_at?->diffForHumans() ?? '—' }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    @can('staff.manage')
                                        <a href="{{ route('admin.staff.edit', $member) }}" class="rounded p-1.5 text-stone-500 hover:bg-stone-100">
                                            <x-icon name="edit" :size="16" />
                                        </a>
                                        @if($member->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="rounded p-1.5 text-stone-500 hover:bg-stone-100">
                                                    <x-icon name="trash" :size="16" />
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $staff->links() }}</div>
@endsection
