@extends('layouts.admin')

@section('title', __('admin.sidebar.inbox'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.inbox')" :description="__('admin.inbox_intro')">
        <span class="admin-btn-secondary pointer-events-none">{{ $unread }} {{ __('admin.unread') }}</span>
    </x-admin.page-header>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.name') }}</th>
                        <th>{{ __('admin.subject') }}</th>
                        <th>{{ __('admin.date') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th class="text-end">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $message)
                        <tr class="{{ $message->status === 'unread' ? 'font-medium' : '' }}">
                            <td>
                                <p>{{ $message->name }}</p>
                                <p class="text-xs text-stone-500">{{ $message->email }}</p>
                            </td>
                            <td>
                                <p>{{ $message->subject ?: Str::limit($message->message, 60) }}</p>
                            </td>
                            <td class="text-xs text-stone-500">{{ $message->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <x-admin.status-pill :label="$message->status === 'unread' ? __('admin.unread') : __('admin.read')" :color="$message->status === 'unread' ? 'amber' : 'stone'" />
                            </td>
                            <td class="text-end">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.inbox.show', $message) }}" class="text-xs font-medium text-stone-700 underline">{{ __('admin.open') }}</a>
                                    <form method="POST" action="{{ route('admin.inbox.destroy', $message) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.inbox_intro')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
