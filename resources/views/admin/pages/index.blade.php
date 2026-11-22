@extends('layouts.admin')

@section('title', __('admin.sidebar.pages'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.pages')" :description="__('admin.pages_intro')">
        <a href="{{ route('admin.pages.create') }}" class="admin-btn-primary">{{ __('admin.add_page') }}</a>
    </x-admin.page-header>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>{{ __('admin.title') }}</th>
                        <th>{{ __('admin.slug') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th>{{ __('admin.in_footer') }}</th>
                        <th class="text-end">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pages as $page)
                        <tr>
                            <td class="font-medium">{{ $page->title }}</td>
                            <td class="text-stone-500">/page/{{ $page->slug }}</td>
                            <td><x-admin.status-pill :label="$page->status === 'published' ? __('admin.published') : __('admin.draft')" :color="$page->status === 'published' ? 'emerald' : 'stone'" /></td>
                            <td>{{ $page->show_in_footer ? __('admin.yes') : '—' }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" title="{{ __('admin.edit') }}">
                                        <x-icon name="edit" :size="16" />
                                    </a>
                                    <a href="{{ route('store.page', $page->slug) }}" target="_blank" class="rounded p-1.5 text-stone-500 hover:bg-stone-100" title="{{ __('admin.view_site') }}">
                                        <x-icon name="external" :size="16" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin.empty :title="__('admin.no_results')" :text="__('admin.pages_intro')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $pages->links() }}</div>
@endsection
