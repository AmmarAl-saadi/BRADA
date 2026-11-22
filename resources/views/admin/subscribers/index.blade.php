@extends('layouts.admin')

@section('title', __('admin.sidebar.subscribers'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.subscribers')" :description="__('admin.subscribers_intro')">
        <a href="{{ route('admin.subscribers.export') }}" class="admin-btn-secondary">{{ __('admin.export_csv') }}</a>
    </x-admin.page-header>

    <div class="admin-card overflow-hidden">
        <div class="border-b border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-600">
            {{ $total }} {{ __('admin.subscribers') }}
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.email') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th>{{ __('admin.joined') }}</th>
                        <th class="text-end">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscribers as $subscriber)
                        <tr>
                            <td class="font-medium">{{ $subscriber->email }}</td>
                            <td><x-admin.status-pill :label="ucfirst($subscriber->status)" :color="$subscriber->status === 'subscribed' ? 'emerald' : 'stone'" /></td>
                            <td class="text-stone-500">{{ $subscriber->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.subscribers.destroy', $subscriber) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.subscribers_intro')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $subscribers->links() }}</div>
@endsection
