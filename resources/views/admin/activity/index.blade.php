@extends('layouts.admin')

@section('title', __('admin.sidebar.activity'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.activity')" :description="__('admin.activity_intro')" />

    <form method="GET" class="admin-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-44 flex-1">
            <label class="admin-label" for="q">{{ __('admin.search') }}</label>
            <input id="q" name="q" value="{{ request('q') }}" class="admin-input">
        </div>
        <div>
            <label class="admin-label" for="user">{{ __('admin.staff') }}</label>
            <select id="user" name="user" class="admin-input">
                <option value="">{{ __('admin.any') }}</option>
                @foreach($staff as $member)
                    <option value="{{ $member->id }}" @selected(request('user') == $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="admin-label" for="from">{{ __('admin.from') }}</label>
            <input id="from" type="date" name="from" value="{{ request('from') }}" class="admin-input">
        </div>
        <div>
            <label class="admin-label" for="to">{{ __('admin.to') }}</label>
            <input id="to" type="date" name="to" value="{{ request('to') }}" class="admin-input">
        </div>
        <button type="submit" class="admin-btn-secondary">{{ __('admin.filter') }}</button>
    </form>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.date') }}</th>
                        <th>{{ __('admin.staff') }}</th>
                        <th>{{ __('admin.action') }}</th>
                        <th>{{ __('admin.details') }}</th>
                        <th>{{ __('admin.ip') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-stone-500">{{ $log->created_at?->format('d M Y, H:i') }}</td>
                            <td>{{ $log->user?->name ?? __('admin.system') }}</td>
                            <td class="font-mono text-xs">{{ $log->action }}</td>
                            <td>{{ $log->description }}</td>
                            <td class="text-xs text-stone-400">{{ $log->ip }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.activity_intro')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
